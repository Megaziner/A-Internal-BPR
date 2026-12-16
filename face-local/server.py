"""Loopback-only 1:1 verification for the Bank Kotabaru pilot."""
import base64
import binascii
import hmac
import os
from pathlib import Path
from threading import Lock

import cv2
import numpy as np
from flask import Flask, abort, jsonify, request
from openvino import Core, Type
from waitress import serve

LIMIT = 3 * 1024 * 1024
ROOT = Path(__file__).resolve().parent
SECRET = os.environ.get('BPR_FACE_SECRET', '')
if len(SECRET) < 32:
    raise RuntimeError('BPR_FACE_SECRET harus minimal 32 karakter.')
models = Path(os.environ.get('BPR_FACE_MODELS', str(ROOT / 'models')))
detector = cv2.FaceDetectorYN.create(str(models / 'face_detection_yunet_2023mar.onnx'), '', (320,320), 0.85, 0.3, 5000)
recognizer = cv2.FaceRecognizerSF.create(str(models / 'face_recognition_sface_2021dec.onnx'), '')
pad = Core().compile_model(str(models / 'anti-spoof-mn3.xml'), 'CPU')
pad_dtype = np.uint8 if pad.input(0).element_type == Type.u8 else np.float32
guard = Lock()
app = Flask(__name__)
app.config['MAX_CONTENT_LENGTH'] = 5 * 1024 * 1024
similarity_min = float(os.environ.get('BPR_FACE_MATCH_MIN','0.50'))
live_min = float(os.environ.get('BPR_FACE_LIVE_MIN','0.90'))
if not 0 < similarity_min < 1 or not 0 < live_min < 1:
    raise RuntimeError('Ambang model harus antara 0 dan 1.')

@app.before_request
def authorise():
    if not hmac.compare_digest(request.headers.get('Authorization','').encode('utf-8'), ('Bearer '+SECRET).encode('utf-8')):
        abort(401)

def read_image(payload):
    try:
        raw = base64.b64decode(payload['image'], validate=True)
        if not 0 < len(raw) <= LIMIT:
            abort(422)
        image = cv2.imdecode(np.frombuffer(raw, np.uint8), cv2.IMREAD_COLOR)
    except (KeyError, TypeError, binascii.Error, cv2.error):
        abort(422)
    if image is None or not (160 <= image.shape[0] <= 2400 and 160 <= image.shape[1] <= 2400):
        abort(422)
    return image

def describe(image):
    height, width = image.shape[:2]
    detector.setInputSize((width,height))
    _, faces = detector.detect(image)
    if faces is None or len(faces) != 1:
        abort(422)
    x,y,w,h = faces[0,:4]
    if min(w,h) < 86 or x < 0 or y < 0 or x+w > width or y+h > height:
        abort(422)
    aligned = recognizer.alignCrop(image,faces[0])
    vector = recognizer.feature(aligned).reshape(-1)
    if vector.shape != (128,) or not np.isfinite(vector).all():
        abort(422)
    return faces[0],vector

def passive_liveness(image, face):
    x,y,w,h = face[:4]
    size = max(w,h) * 1.2
    cx,cy=x+w/2,y+h/2
    h0,w0=image.shape[:2]
    crop=image[max(int(cy-size/2),0):min(int(cy+size/2),h0),max(int(cx-size/2),0):min(int(cx+size/2),w0)]
    frame=cv2.resize(crop,(128,128),interpolation=cv2.INTER_LINEAR)
    result=pad([np.ascontiguousarray(frame.transpose(2,0,1)[None],dtype=pad_dtype)])[pad.output(0)]
    score=float(np.asarray(result).reshape(-1)[0])
    return np.isfinite(score) and score >= live_min

@app.post('/enroll')
def enroll():
    image=read_image(request.get_json())
    with guard:
        _,vector=describe(image)
    return jsonify(embedding=vector.tolist())

@app.post('/verify')
def verify():
    payload=request.get_json()
    image=read_image(payload)
    try:
        expected=np.asarray(payload['embedding'],dtype=np.float32)
    except (KeyError,TypeError,ValueError):
        abort(422)
    if expected.shape != (128,) or not np.isfinite(expected).all():
        abort(422)
    with guard:
        face,vector=describe(image)
        live=bool(passive_liveness(image,face))
        match=bool(recognizer.match(expected[None],vector[None],cv2.FaceRecognizerSF_FR_COSINE)>=similarity_min)
    return jsonify(match=match,live=live)

if __name__ == '__main__':
    serve(app,host='127.0.0.1',port=8765,threads=2,max_request_body_size=app.config['MAX_CONTENT_LENGTH'])
