import 'dart:typed_data';

import 'package:image/image.dart' as img;

typedef FieldPhotoPixels = ({int width, int height, Uint8List rgba});

FieldPhotoPixels prepareFieldPhoto(
  ({Uint8List raw, int size, int? landscapeRotation}) args,
) {
  final original = img.decodeImage(args.raw);
  if (original == null) {
    throw const FormatException('Foto kamera tidak dapat dibaca.');
  }
  var photo = img.bakeOrientation(original);
  final rotation = args.landscapeRotation;
  // Some camera outputs still use portrait pixels after applying their EXIF.
  if (rotation != null && photo.width < photo.height) {
    photo = img.copyRotate(photo, angle: rotation);
  }
  if (photo.width > args.size || photo.height > args.size) {
    photo = photo.width >= photo.height
        ? img.copyResize(photo, width: args.size)
        : img.copyResize(photo, height: args.size);
  }
  return (
    width: photo.width,
    height: photo.height,
    rgba: photo.getBytes(order: img.ChannelOrder.rgba),
  );
}
