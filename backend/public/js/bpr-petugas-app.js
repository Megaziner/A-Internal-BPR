// Dari android/assets/monitoring_android.html (c5c51b1d972576a8cdd85a06f5340ec1bace0f17).
(() => {
'use strict';
  const brandLogo = 'data:image/webp;base64,UklGRq4QAABXRUJQVlA4TKEQAAAvOwAOAE2YadtGy7Up4Y94ICL6PwFK4KgtqleAXAVeTz/NG98sGEWSJCX3AvwrXAnz5OhABxPbtpUc3OFmEvMfDIvokn7CkiYGjSQpqrt//xpHwTNj/4MLisHmslMcsBkALsWs23cR2AzgEpasTcbf1iMA/61TNJ+t8b6XBrB14YmhbbX1rsu8XwS3C/FD9fL/3Ag/4SeN+Fbdyq+bcfqAAAVBAIxhIG2b1L/t7xoiYgJ86+gTWiSzgba17Wlb6f0lh8p7mJlnbmDu/2TOmHk2MyexLUvfWo3TuLmC37QlSVIkSeYeWT29e/x0//9ZzMzDMzUZHhQkSVIkSeYeWQ2zx/T/l9yPlmF2EjxCgds2SnvMfH0DbWvb07bSL/2SrRjiOAwdZmaGG5grnrM5ZWYot9kOOmTZwtO5hD0UbdtOG0n3vvckK1UNvztcMPyLzMwz1e1IekBLkiRFkuURiVXT1fuYmZnfCd5hGP5x8DFdauQdgJnf8vbANlQlRGRUQic4uIA+cbY6ABM29SDYLhARDdYQSsEARO5gwDGQrXERe58CAxzE1hAwwA6CRYBAG8NAdJCD0WgEhhNFVYZ7gPTSwZt6ODIjxgGDorYxnNb1AI5p0SgmMAyO4xjAL5wcYdMB4eJpgrcHIBlwdwM4zY3W7HvOadNmG4IwGcdhYQwg1c48YUERoyxEtosEDcRuWMsPxg83q5kvb1L4C0xYkHGko5FIcTYg+MULC+7NZVDxsRip1+sc7revhm/w9184MQWbERqRBeyLgoIMoB1mOqq+cvOf91/u8fq+rq7x3y9dMzMqusrcim5gMYw4ZCT4HgCWCjAYbRYA+3v05gsvvXK7n+8oJ+/efvnaCYSxwLK3tmEHJHbDhIOBoIYWHYgiB1XrBvOUejNU0xQ/nvRay+/pfMZMAi1jDJ67hLsAQEYwsbv7PpJKgA5KAPg+9a2N6KRFdKycI+Bd3m8fIhojrOYJ4A5ge9DgDIYAAoYGShoOgC8gbLfZCfPZvzJch7GG2msXvUWle6OKEB6gYAIagvNjNci4i05kX2Xn/OqrcvplsajQi5vTZquEu34yDF/cdcJSSwqBegJI5/l7YQCIMCQsCxWH5VNefsI3Uzto/eaPMhHGag7F+nr0iblBUlWsCQAPRY17Mu4FOl7v3U465Wxj/v1xN87E9qRpjag6NEIvFHy8rR+EpsYKLAI0YFB0WENiwI/Cpxs//wgXJtldxdCXh9nBsjM7GCJXRqaNJ31j9HBkNzWbiDQCQGwg7Mkf4duTu3nnZ7rO/reFsjjV1lycV4CwR4O+DPqiwutZZLpNfTcTShTN2Br2kgLYBbBn8zRg4TAh3tHg76noaPeih5pe5OEpuwjcibSZuf0Ufpz67BHJGr869PXRN2p0ZAuN4+WNrx0Eg4C1qN/zxB3ztuvlhZ7kbYWOQFwND65RJbJt8PrsN84x0TbcSz4ZzZjoQPZwhR4CtgktolktjRp934P3JzGilQ/aqbxZswZevInoi+Ju/HYXr2bpij9W6RGDyt9dzJ23wER9DuzxknHANsF2i8Zrrh804Izu+VGGiUr5MoGMQE8dpU+kEIwAaY9x5iUf/t1JUl40c9Xyf/+f7G0sYxvZfaD9wr0RAE5yG9iMkQfKNZKHKZhR/vPZUB4MjjOb22+fx/wc4bizWQtt/FzfWo9Zk92u7ntj6j/eWxmf2OMPf+a5G0IBbXMULhmFB4PFYZPiVPVOZTLJtYveo5Hs0dIsWHZQFLy0hIFW0muYlrQERF3Q8wrotdWp8sPvO/srvKIDmHr4iXCwQLY7sQiX3Er5XgEXxndOu9HybnQW3qy4w9mWTFNWGLQhr08/qd7r07Q2NThK3rgKyOnT67WfP989d6qpQmtgAxgf3IJslwGaTsUGmn2KdnM2P6AABzeNGe1fKCg80/y4wDb9Q9rNcrPtH4PsoY0jroi7XbkJtz0989tfqRedIyMZEBoHhoBzm71VB02/eoui1MqD8n1TxsOAVsuqAX4gP0bb0e/GFq+u/X3l3rojzegy1O6cW+mgWWe9/ClZDkxVCJRFBViLxsGODOyY6VXKB5tsC04VPhESwrKuaNS1UTG2HMhh3NoVSqPuZSEjbp32H+0H0/uwajO9Ou7YYiC6bkte2oiHpgEC/s9c1jjEJjZzuaYdZf0BJadn80AyGPNcjEnyWtq9xJefDiItHzeuayBXk8xJFO/80spvjKMnHuCsPLplBSg/mpfPL4WMMtEKCABmmhHRIKiGPGTDLp6P9L3+eJPejns6PvdjN1vxjUYa4UGlKdFHuoFzCJwkU73mpK2Sv5eJ239bT9zRdK4cD262PyV1Y73daXXJg5e27R7AABOGi5+Yfj1kQ22NlhMy03r9gy/lx2v9cnm67J+sYw6WpBnqmnf2tFiFrPYSwlKuP0rXq9H9/2d4XBB/nVe3cWmK/jA4WfHAiG5w1l9fpc9u8t2eviC9c4mNRYoC4yAn14jSFNKRazPrt4Tvbdh404+Na4JQ4vDZu7zRZTNuivnLsYLSeSiMyhQnfZyMLR87s1BFS8URtT5BEiwQrLr0lraMwG+3/llkiC0NsjZJpM4M2Y37v538RGsj5RsDO0fsyFtmzhbX2brb0uutKp3NRUNo9a6mXFuSo0chEEYoYy6NKTcGgAqv2Ul3U4U53fFvmx49AG+mDKsyzZ473dp/JI/Pik9PNn2G/Iy+LNpZ246iWnmww7Wwq4bLynAGi/UJUsGM1TvHnVKaI9pg7EVGpQbLQqSytP0Zrj2wclxz09d3Wpt6y+xBlhAGyqLxhu0dSHQurpmXnSJnz7K2aY/rrcUwow/2RUHyrvlWlkFM+UyBDA/KFnrbvDQS6WrhuOpMqwarOoIRAZ1b1V4sqkWQll9aP+9us4KWxAAAiIFcAzUBE/mhUo2Eg0FnVXrtaqeJabYEYRlYQpy9BKdhZSZfq6cXbWH+1qGoGbX4KO+I9flAJmsJMTJpWNXCbUsxZ82GrdTB8qCb3yf19cC++BN3weYXYmkdoVQrzfhhddxT6M/QLVROffnq4UNFIberECjGc4JkctxYsmHm0OXotE0n8oZQIzteSrnictXoRI1FJWRTOruQWTfn4bWt/JpWLtrnpcfsaweSdpSQCwgEAHAQ3EU7pOzuIEg+Dvbhnm3dA6UlzVNKaLHkDZ4TQD0dVOBOmlEvsxLGpChNhhf6KMVRsKs1AVWMxMA0nStXSEg3o6uKLFZmbcELV9+APUrlgEPOKXALKkEAsOSqG6d8lFH7mL1h1esD+eRx+fOBtA0l7v4T9Yw3v8HxiIVUUccWkVkzJT/dIYYteMyQUQpdsVrm3Wx7kTcBQSPX2LnO7vfI+bqPFqKoseNvEC86uh3/3vI7uz1WsaQqLtH08l63YHSABKHwSomFZZTBY4G9y8oKdCq9PigoQ6Pb01LNWW2e4ARSt6MrUGJvNq1G5+gYDRgjEjG9ktQVnqS0wQW8SrdO7+rmHsDXWlNZstrtlPPy57s37vLbC4+9pLRHSbV9mC0pGGPZdgi1qR7mdxwr3N6VieAS5RHDzBaNp6896xTKmgMxMjOFnEpji6bUNRaVGUqmQpSYZeYhvLjx0qS5YKzLtmB6VE7RlfkWX/50rpa//Lb451m/7r+S4h0AIl/yHW7nsMAIsMSyq0XR4trqe+6g3/uufAI7wRJaTQjRRegGylbgg5KpGqONU4bqMFdORJnxECJEhKlYkpyV2xSvvFSIZUAWpQixBj8cSnOo6FU4N4mb//378L9fX9o83OdOzZhvkqQS3hwnJAbStoIga3lkteiJq8OvpnkMj9kjjuk4JLNSZ5W6ap4TP2Occt0ziZ7NPql1fFlhvR7l7cjT5kTkhDXC1Z5bHwrpjCMPmwPBeWGtG++bK5HZdL+wR9pFF24TOUeJ5TzHRweJ6lkgKJlgwwAgIAwTtJuV359qsPCy05cRXsQteGCtTUiJUe4rL241tgXpqdyaudry82HNMbfVo5oV+0zolkhCJQUSKUOyNCEFUrGkzGovVjHxqWatyyVjnsHTE8d98RMrb3SzMnlUo+pIEIue6kJBm/DEverRW2SCpNG4Q3bjTEWVeucplyWW70zRN+Y549lyrXxb6ca+qdXpP6GSgKhfbw2pUSgpZLKSsDI1Ke62z0HvFFgdqxpGNXdPr7PbnWEUl0Ld/B6lPyQpC4BhwgYwJQpaciOuNp/RrVV++eXo+bHUXRZjGFlznuf07+T+0GuiaQm5lCvhiepgehrWjDRuJy0VJotGiA0EOwonoBUjBZkYa2EldLx5BrKP8VoSNu7Uouj1SZFnc7ULYW3lcaCCBGDAwfkY2dE1f5mXb/Wesv1n8UbbhMfJ8WYa3hweKCrt4+WuzeNq+ataWbPpXgjpalsHmlfJG/KD1iv6/0F4C+5q5H54S2tTpqLuwNFK2GqA2iRdutpe4VfhGrytvhvlNO7a47/ffL2u/Zc3fKrmc5ZgILNLV+F5XrkaQu9Hn+T2A6/t8fQlSeIRLe456EhcCpOMCRlce3TYKtWAkkdNlxVzcTgd5gTo4lCuOxUocSyxK7YAU42UjDSPbOrJnAmOkDQiURoEYsn2uHoTW3fsLZDIas66PL9b/YSIAiDSai/r4anXZ7zwOm5+f3l2aI4N+A6nIGi2xEBie47beVSyTbpWkgQTvJAb9aScZkfUislO04gHK3IFIsERkEAMKU4vyLOVKKfZ1ZBlBJQBNNQuKXsPPqGc5fLA8d/vPxQ+G9PYAOxuza64+co7S82pzBXDnsQuL72BMUkaTKAB9ISfh9F93aspprsiQm6EA6zkakhQ0UAUNhppOkmtiEYYYfawjojpCiX3JLtZ94oWzchDgBYyJxQBg6K8Vjbr9V+/rs/vMAUApFuv37I/qnoRHlWdDGfPTzrpg5/d5dixancHi6kY188VD0wdGrXVlybztWt2Vb02x1AP0+x1+1iPlR5oZFlrhdqLdZ4nOX1Am1jRR5WaTETCs+W2r5xbWC/P9PfJZ/Xq5x9f/HhtqReIUzBzC/iTC8+id8Jbh7nJB6919DIeUuF9ykoUrQRMwazuDXMFCB1a6stE5Z0cXZTQAtIwyWrRnEeai6Ir4djKbNF0rJkpiWrJrE4HlShyUJU4NQeXqv1SXfNorRc/owDO0z0RmSYAqR7lpWXk3X873XWmd7t0bKl+b2Cx6bYBFjqQCoghdGyTuyaX6hwtukNAGCChtxt3MsB5IctEJoVTnVQ6UmUTdSBBVFTLI6i61rQSOGVRX+8vf1pApp7eyhOsCjH2+/38emkx13Lx5g3NykPvM3r5vuJw8CxJCfKirDLKwEgYaLquxY1qEQ61BwEVCCT2DlKeEVXIBUmlipIwXSUh7kpAJrGOSdN9W/s5I8ZowpzvUTy+/DYFYdMYedcyLa1hLuav48XzqR4VJalYxWcMY0MGkiVJLQQEui8yN8+SEUmAARhwyQDEjQDg3mUHu1TA6KOk3lWNZUAD8FyGY7RhuIBiMerr3w0NAQ4R6mUZANvvmsTWODYGkC43jgQA0P8B5KIQNaPZAnAG6ZgwKYBUgPeEfQBRvYkZ7FTZBjs1AoCg1KUtuxYHpDEAUhmCCRJgQtA3Rrn7pRyHbCnHJhET3QwaddEiBtuYlEGYAO4qwP2RSdo5PyF3N3qn+sTQjQQA';

  const dateFormat = (options) => new Intl.DateTimeFormat('id-ID', {timeZone: 'Asia/Makassar', ...options});
  const timeFormat = new Intl.DateTimeFormat('en-GB', {
    timeZone: 'Asia/Makassar', hour: '2-digit', minute: '2-digit', second: '2-digit', hourCycle: 'h23'
  });
  const dateObject = (value) => new Date(`${value}T12:00:00+08:00`);
  const fullDate = (value) => dateFormat({weekday: 'long', day: 'numeric', month: 'long', year: 'numeric'}).format(dateObject(value));
  const shortDate = (value) => dateFormat({day: 'numeric', month: 'short', year: 'numeric'}).format(dateObject(value));
  const monthName = (value) => dateFormat({month: 'long', year: 'numeric'}).format(dateObject(value));

  const safe = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
  })[char]);


  const mainTabs = [
    {page: 'today', label: 'Hari Ini', icon: 'house'},
    {page: 'activities', label: 'Kegiatan', icon: 'clipboard-list'},
    {page: 'history', label: 'Riwayat', icon: 'history'},
    {page: 'stationery', label: 'ATK', icon: 'package'}
  ];
  const categories = [
    {label: 'Survei', icon: 'map-pin', color: 'green'},
    {label: 'Analisis', icon: 'file-chart-column', color: ''},
    {label: 'Prospek', icon: 'users-round', color: 'lavender'}
  ];

  function ico(name, size = 20) {
    return `<span class="ico glyph-${name}" style="--i:${size}px" aria-hidden="true"></span>`;
  }
  function tile(name, color = '', size = 18) {
    return `<span class="icon-tile ${color}">${ico(name, size)}</span>`;
  }
  function badge(label, tone = 'neutral', icon = '') {
    return `<span class="badge ${tone}">${icon ? ico(icon, 13) : ''}${safe(label)}</span>`;
  }
  function btn(label, action, tone = 'primary', {icon = '', data = '', disabled = false} = {}) {
    return `<button type="button" class="btn ${tone}" data-action="${action}"${data? ` data-value="${safe(data)}"` : ''}${disabled ? ' disabled' : ''}>${icon ? ico(icon, 17) : ''}${safe(label)}</button>`;
  }
  function iconBtn(icon, label, action, value = '', extra = '') {
    return `<button type="button" class="icon-btn ${extra}" aria-label="${safe(label)}" title="${safe(label)}" data-action="${action}"${value ? ` data-value="${safe(value)}"` : ''}>${ico(icon, 20)}</button>`;
  }
  function heading(title, sub = '', control = '') {
    return `<div class="page-head${control ? ' with-action' : ''}"><div><h2 tabindex="-1" data-screen-heading>${title}</h2>${sub ? `<p>${sub}</p>` : ''}</div>${control}</div>`;
  }
  function stat(label, value, attr = '') {
    return `<div><dd${attr ? ` ${attr}` : ''}>${value}</dd><dt>${label}</dt></div>`;
  }
  function dateControl(value, source) {
    return `<button class="date-field" type="button" data-action="date" data-value="${source}" aria-label="Ubah tanggal, ${safe(shortDate(value))}, WITA">
      ${ico('calendar-days', 17)}<span class="date-text">${safe(shortDate(value))}</span>
      <span class="zone">WITA</span><span class="chev">${ico('chevron-down', 15)}</span></button>`;
  }
  function appbar(title = '', subtitle = '', mode = '') {
    if (!title) {
      return `<header class="appbar"><div class="app-brand">
        <span class="logo"><img src="${brandLogo}" alt=""></span>
        <div><strong>Monitoring Petugas</strong><small>Bank Kotabaru</small></div></div>
        <button class="avatar" type="button" data-action="profile" aria-label="Profil petugas">${safe(initials())}</button>
      </header>`;
    }
    return `<header class="appbar inner-bar ${mode}">${iconBtn('arrow-left', 'Kembali', 'back')}
      <div class="inner-label"><strong>${title}</strong>${subtitle ? `<small>${subtitle}</small>` : ''}</div></header>`;
  }
  function tabbar() {
    return `<nav class="tabbar" aria-label="Menu aplikasi">${mainTabs.map(({page, label, icon}) => `
      <button type="button" class="tab" data-action="tab" data-value="${page}"${mainScreen(state.screen) === page ? ' aria-current="page"' : ''}>
        <span class="tab-icon">${ico(icon, 19)}</span><span>${label}</span>
      </button>`).join('')}</nav>`;
  }
  function page(markup, className = '') {
    return `<div class="app-scroll"><div class="page ${className}">${markup}</div></div>`;
  }

  let toastTimer;
  function notify(message, error = false) {
    clearTimeout(toastTimer);
    toast.className = `toast show${error ? ' error' : ''}`;
    toast.innerHTML = `${ico(error ? 'info' : 'check-circle-2', 17)}<span>${safe(message)}</span>`;
    toastTimer = setTimeout(() => {
      toast.classList.remove('show');
      toast.textContent = '';
    }, 3000);
  }

  function dialogFooter(primary, action) {
    return `<div class="sheet-foot btn-row">${btn('Batal', 'dismiss', 'secondary')}${btn(primary, action)}</div>`;
  }

  function timeDialog(sheet) {
    const prefix = sheet.label.toLowerCase();
    return [
      `Pilih waktu ${prefix}`,
      `<p class="subline">Format 24 jam · WITA</p>
       <div class="time-fields">
         <div class="field"><input id="hour" class="time-input" data-sheet-field="hour" inputmode="numeric" maxlength="2" placeholder="00" value="${safe(sheet.hour)}"><label for="hour">Jam</label></div>
         <span class="sep" aria-hidden="true">:</span>
         <div class="field"><input id="minute" class="time-input" data-sheet-field="minute" inputmode="numeric" maxlength="2" placeholder="00" value="${safe(sheet.minute)}"><label for="minute">Menit</label></div>
       </div>
       <div class="time-meta"><p id="sheet-error" class="field-error" aria-live="polite"></p>
         <button class="text-btn" type="button" data-action="now-time">${ico('clock-3', 15)} Gunakan jam sekarang</button></div>`,
      dialogFooter('Simpan waktu', 'commit-time')
    ];
  }

  function dateDialog(sheet) {
    const {year, month} = sheet;
    const firstWeekDay = (new Date(Date.UTC(year, month, 1)).getUTCDay() + 6) % 7;
    const numberOfDays = new Date(Date.UTC(year, month + 1, 0)).getUTCDate();
    const prefix = `${year}-${String(month + 1).padStart(2, '0')}-`;
    const titles = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
    const days = Array.from({length: numberOfDays}, (_, index) => {
      const day = index + 1;
      const value = `${prefix}${String(day).padStart(2, '0')}`;
      const selected = sheet.date === value;
      return `<button class="day${selected ? ' selected' : ''}${value === today() ? ' today-token' : ''}" type="button" data-action="pick-date" data-value="${value}" aria-label="${fullDate(value)}" aria-pressed="${selected}">${day}</button>`;
    }).join('');
    return ['Pilih tanggal',
      `<div class="calendar-head">${iconBtn('chevron-left', 'Bulan sebelumnya', 'month', '-1')}
        <strong>${monthName(`${prefix}01`)}</strong>${iconBtn('chevron-right', 'Bulan berikutnya', 'month', '1')}</div>
       <div class="calendar-grid">
         ${titles.map((title) => `<span class="day-title">${title}</span>`).join('')}${'<span aria-hidden="true"></span>'.repeat(firstWeekDay)}${days}
       </div>`, dialogFooter('Terapkan', 'commit-date')];
  }

  function stockDialog(sheet) {
    const product = stockById(sheet.id);
    const products = sheet.edit
      ? [product]
      : state.stock.filter(({id}) => !hasOwn(state.items, id) && stockLimit(id) > 0);
    if (!product) return ['Pilih barang ATK', '<p>Belum ada barang lain dengan stok tersedia.</p>', `<div class="sheet-foot">${btn('Tutup', 'dismiss', 'secondary block')}</div>`];
    const options = products.map((item) => `<button type="button" class="choice${product.id === item.id ? ' selected' : ''}" data-action="choose-stock" data-value="${item.id}" aria-pressed="${product.id === item.id}">
      ${tile(item.icon, 'green', 15)}<span class="row-label"><span class="card-label">${safe(item.label)}</span><span class="subline">${safe(item.code)}${item.category ? ' · ' + safe(item.category) : ''} · Stok ${item.available} ${safe(item.unit)}</span></span>
      ${ico(product.id === item.id ? 'check-circle-2' : 'chevron-right', 16)}
    </button>`).join('');
    return [sheet.edit ? 'Ubah jumlah barang' : 'Pilih barang ATK',
      `<div class="sheet-stack">${options}
        <div class="card-line" style="justify-content:space-between;margin-top:4px">
          <div><label class="field-name" for="quantity">Jumlah (${safe(product.unit)})</label><span class="subline">Stok tersedia ${product.available} ${safe(product.unit)}</span></div>
          <div class="stock-qty">
            <button type="button" class="icon-btn" data-action="step-stock" data-value="-1" aria-label="Kurangi jumlah"${Number(sheet.qty) <= 1 ? ' disabled' : ''}>${ico('minus', 17)}</button>
            <input id="quantity" type="text" class="control" inputmode="numeric" maxlength="7" data-sheet-field="qty" value="${safe(sheet.qty)}" aria-describedby="stock-error">
            <button type="button" class="icon-btn" data-action="step-stock" data-value="1" aria-label="Tambah jumlah"${Number(sheet.qty) >= stockLimit(product.id) ? ' disabled' : ''}>${ico('plus', 17)}</button>
          </div>
        </div>
        <p id="stock-error" class="field-error" aria-live="polite"></p>
      </div>`, dialogFooter(sheet.edit ? 'Simpan jumlah' : 'Tambahkan', 'commit-stock')];
  }

  function drawSheet(focus = '#sheet-title') {
    const [title, body, footer] = sheetViews[state.sheet.type](state.sheet);
    overlays.innerHTML = `<div class="sheet-layer" data-sheet-backdrop>
      <section class="sheet" role="dialog" aria-modal="true" aria-labelledby="sheet-title">
        <div class="sheet-handle" aria-hidden="true"></div>
        <div class="sheet-head"><h2 id="sheet-title" tabindex="-1">${title}</h2>${iconBtn('x', 'Tutup panel', 'dismiss')}</div>
        <div class="sheet-body">${body}</div>${footer}
      </section></div>`;
    const focusTarget = overlays.querySelector(focus) ?? overlays.querySelector('#sheet-title');
    focusTarget?.focus({preventScroll: true});
    if (focus.startsWith('[data-action="pick-date"]')) focusTarget?.scrollIntoView({block: 'nearest'});
    if (state.sheet.type === 'stock' && state.sheet.id) updateStockControls();
  }
  function openSheet(sheet) {
    sheetOrigin = document.activeElement;
    state.sheet = sheet;
    app.inert = true;
    drawSheet();
    syncBrowserBack();
  }
  function closeSheet(restore = true) {
    if (state.sheet?.type === 'proof') URL.revokeObjectURL(state.sheet.src);
    state.sheet = null;
    app.inert = false;
    overlays.replaceChildren();
    if (restore && sheetOrigin?.isConnected) sheetOrigin.focus({preventScroll: true});
    syncBrowserBack();
  }

const app = document.querySelector('#app');
const last = entries => entries[entries.length - 1];
const hasOwn = (object, key) => Object.prototype.hasOwnProperty.call(object, key);
const mainScreen = screen => ({form:'activities',report:'history'})[screen] ?? screen;
const overlays = document.querySelector('#overlays');
const toast = document.querySelector('#toast');
const appearance = () => document.documentElement.dataset.appearance === 'dark' ? 'dark' : 'light';
const today = () => new Intl.DateTimeFormat('sv-SE', {timeZone: 'Asia/Makassar'}).format(new Date());
const clock = () => timeFormat.format(new Date());
const fromInstant = value => Date.parse(value.includes('T') ? value : value.replace(' ', 'T') + 'Z');
const zonedTime = value => value ? timeFormat.format(fromInstant(value)).slice(0, 5) : '—';
const minute = () => clock().slice(0, 5);
const monthTitle = value => dateFormat({month: 'long'}).format(dateObject(value));
const statusTone = status => ['Tercatat', 'Disetujui', 'Dikirim', 'Selesai'].includes(status) ? 'good'
  : status === 'Ditolak' ? 'neutral' : 'warm';
const category = label => categories.find(row => row.label === label) ?? {icon: 'clipboard-list', color: ''};
const state = {
  screen: 'today', user: {}, day: today(), home: {}, month: null, breaks: [],
  historyDate: today(), history: {},
  drafts: [], forms: [], catalogLoaded: false, form: null, formParent: 'activities', errors: {},
  sheet: null, stock: [], items: Object.create(null), requests: [], requestPage: 1,
  requestPages: 1, atkStatus: '', note: '', atkPending: false, report: null,
};
const loads = new Map();
const web = window.officerWeb;
const call = web.call;
let actionBusy = false;
let sheetOrigin;
let unwindingHistory = false;

function syncBrowserBack() {
  queueMicrotask(() => {
    if (unwindingHistory) return;
    const layerOpen = state.screen !== 'today' || state.sheet || document.querySelector('.camera-overlay');
    if (layerOpen && !history.state?.petugasLayer) history.pushState({petugasLayer:true}, '');
    else if (!layerOpen && history.state?.petugasLayer) {
      unwindingHistory = true;
      history.back();
    }
  });
}

window.addEventListener('popstate', () => {
  if (unwindingHistory) {
    unwindingHistory = false;
  } else if (document.querySelector('.camera-overlay')) {
    window.portalCamera.back();
  } else if (!actionBusy) {
    navigateBack();
  }
  syncBrowserBack();
});
document.addEventListener('petugas-camera-change', syncBrowserBack);

const initials = () => String(state.user.name || 'Petugas').trim().split(/\s+/)
  .slice(0, 2).map(word => [...word][0]).join('').toUpperCase();
const stockById = id => state.stock.find(item => item.id === id);
const stockLimit = id => Math.min(1000000, stockById(id)?.available ?? 0);

function draw(scroll = 0, focus = false) {
  app.innerHTML = screens[state.screen]();
  const scroller = app.querySelector('.app-scroll');
  if (scroller) scroller.scrollTop = scroll;
  if (focus) app.querySelector('[data-screen-heading]')?.focus({preventScroll: true});
}
function redraw() {
  draw(app.querySelector('.app-scroll')?.scrollTop ?? 0);
}
function go(screen, scroll = 0) {
  if (state.sheet) closeSheet(false);
  state.screen = screen;
  draw(scroll, true);
  syncBrowserBack();
  if (loaders[screen]) void loaders[screen]();
}
function notice(text) {
  return text ? `<p class="hint status-note" role="status">${ico('info', 17)}<span>${safe(text)}</span></p>` : '';
}
async function load(screen, callback, apply) {
  const stamp = Symbol(screen);
  loads.set(screen, stamp);
  try {
    const value = await callback();
    if (loads.get(screen) !== stamp) return;
    apply(value);
  } catch (error) {
    if (loads.get(screen) === stamp && state.screen === screen) notify(error.message, true);
  } finally {
    if (loads.get(screen) === stamp && state.screen === screen && !state.sheet &&
        !app.querySelector('input:focus,textarea:focus,select:focus')) redraw();
  }
}
const loaders = {
  today: async () => {
    const day = today();
    if (day !== state.day) {
      state.day = day;
      state.home = {};
      state.month = null;
    }
    await load('today', () => call('home'), view => {
      state.home = view;
      state.user = view.user ?? state.user;
    });
    const update = day === state.day;
    if (update) await load('today', () => call('month', {date: day}), rows => {
      if (day === state.day) state.month = rows;
    });
  },
  activities: () => load('activities', () => call('catalog'), data => {
    state.forms = data.forms;
    state.drafts = data.drafts;
    state.catalogError = data.error;
    state.catalogLoaded = true;
  }),
  history: () => load('history', () => call('history', {date: state.historyDate}), data => state.history = data),
  stationery: (status = state.atkStatus) => load('stationery', () => call('atk',{status}), data => {
    state.stock = data.items.map(row => ({
      id: String(row.id), code: row.code, label: row.name, available: row.stock, unit: row.unit, category: row.category,
      icon: /kertas/i.test(row.name) ? 'files' : /pulpen|pena|pensil/i.test(row.name) ? 'pen-line' : 'folder'
    }));
    state.items = Object.assign(Object.create(null), ...Object.entries(state.items)
      .filter(([id]) => stockById(id)).map(([id, count]) => ({[id]: count})));
    state.atkStatus = status;
    state.requests = data.requests.data;
    state.requestPage = 1;
    state.requestPages = data.requests.meta.last_page;
    state.atkPending = data.pending;
  }),
};

function pairs(events = [], date = state.day) {
  const records = [];
  for (const event of events) {
    if (event.action === 'break_start') {
      records.push({id: event.id, date, start: zonedTime(event.effective_at),
        startId: event.id, startedAt: fromInstant(event.effective_at)});
    } else if (event.action === 'break_end' && records.length) {
      const record = last(records);
      record.end = zonedTime(event.effective_at);
      record.endId = event.id;
      record.duration = Math.max(0, Math.floor((fromInstant(event.effective_at) - record.startedAt) / 60000));
    }
  }
  return records;
}
function durationMinutes(session) {
  return Math.max(0, Math.floor((Date.now() - session.startedAt) / 60000));
}
function reportShortcut() {
  const match = state.forms.length === 1 ? state.forms[0].label : '';
  const credit = /kredit/i.test(match) || /kredit/i.test(state.user.team ?? '');
  return `<section><button type="button" class="action-card" data-action="new-report">
    ${tile('clipboard-plus','green',20)}
    <span class="row-label"><span class="card-label">${credit ? 'Catat kegiatan kredit' : 'Catat kegiatan'}</span>
      <span class="subline">${credit ? 'Survei, analisis, atau prospek' : (safe(match) || 'Buat laporan kegiatan petugas')}</span></span>
    ${ico('arrow-right',20)}</button></section>`;
}
function personalKpi(data, day) {
  if (data?.month !== day.slice(0, 7) || !data.metrics?.length) return '';
  const format = new Intl.NumberFormat('id-ID', {maximumFractionDigits: 2});
  const amount = (value, unit) => Number.isFinite(value)
    ? (unit === 'Rp' ? 'Rp' : '') + format.format(value) : '—';
  const actual = metric => `<a class="kpi-source" href="${web.base}/kpi/${encodeURIComponent(metric.id)}?month=${encodeURIComponent(data.month)}"
    aria-label="Lihat sumber realisasi ${safe(metric.label)}">${safe(amount(metric.actual, metric.unit))}</a>`;
  return `<section class="card pad" aria-label="KPI saya">
    <div class="title-row"><h3 class="section-title">KPI saya · ${monthTitle(day)}</h3></div>
    ${data.metrics.map(metric => `<article class="kpi-personal">
      <div class="title-row"><strong>${safe(metric.label)}</strong>
        ${badge(Number.isFinite(metric.percent) ? format.format(metric.percent) + '%' : '—', 'good')}</div>
      <dl class="stats kpi-stats">${stat('Realisasi', actual(metric))}
        ${stat('Target', amount(metric.target, metric.unit))}</dl>
    </article>`).join('')}
  </section>`;
}
function todayPage() {
  const day = state.day;
  const status = state.home.attendance;
  const current = last(pairs(status?.work_date === day ? status.events : [], day));
  const active = Boolean(current && !current.end);
  const restLabel = active ? 'Sedang istirahat' : current ? 'Selesai' : 'Belum istirahat';
  const month = state.month;
  return appbar() + page(`
    ${heading(state.user.name?.trim() ? 'Halo, ' + safe(state.user.name.trim()) : 'Halo', `<span class="dim-row">${ico('calendar-days',15)} ${fullDate(day)}</span>`,
      iconBtn('refresh-cw','Segarkan status','refresh','today','outline'))}
    ${notice(state.home.error)}
    <section class="clock-card" aria-label="Waktu setempat">
      <div class="clock-tag">Waktu setempat</div><div class="clock-value"><time data-live-clock>${clock()}</time><span>WITA</span></div>
      <div class="orbit-icon">${ico('clock-3',24)}</div>
    </section>
    <section class="card pad rest"><div class="rest-head">
      <div class="card-line">${tile('coffee','green',17)}<h3 class="section-title">Istirahat hari ini</h3></div>${badge(status ? restLabel : 'Memuat status', active || current ? 'good' : 'warm')}</div>
      <dl class="stats rest-values">${stat('Mulai', current?.start || '—')}${stat('Selesai', current?.end || '—')}
        ${stat(active ? 'Berjalan' : 'Durasi total', status ? `${active ? durationMinutes(current) : Math.floor((status.break_seconds ?? 0) / 60)} mnt` : '—',
          active ? `data-rest-duration="${current.startedAt}"` : '')}</dl>
      ${btn(state.home.pending ? 'Coba kirim lagi' : active ? 'Selesai istirahat' : 'Mulai istirahat',
        'break','primary block',{icon:active?'square':'play',disabled:!state.home.pending && (status?.work_date !== day || !status?.available?.length || state.home.offline)})}
      <p class="caption" style="margin-top:7px">Mulai dan selesai wajib memakai foto kamera berlokasi dan berwaktu WITA.</p>
    </section>
    ${reportShortcut()}
    ${personalKpi(state.home.kpi, day)}
    <section class="card pad">
      <div class="title-row"><h3 class="section-title">Istirahat ${monthTitle(day)}</h3>${ico('calendar-range',16)}</div>
      <dl class="stats month-values">${stat('Hari tercatat', month?.length ?? '—')}
        ${stat('Sesi selesai', month?.reduce((sum, row) => sum + pairs(row.events).filter(record => record.end).length, 0) ?? '—')}
        ${stat('Perlu dicek', month?.filter(row => row.needs_review).length ?? '—')}</dl>
    </section>
`,'today') + tabbar();
}

function activitiesPage() {
  const credit = /kredit/i.test(state.user.team ?? '');
  return appbar() + page(`
    ${heading('Kegiatan', credit ? 'Laporan kegiatan kredit petugas.' : 'Laporan kegiatan petugas.')}
    ${notice(state.catalogError)}
    ${state.catalogLoaded && !state.forms.length && !state.catalogError
      ? emptyCard('clipboard-list','Belum ada formulir yang tersedia untuk tim Anda') : reportShortcut()}
    <section><div class="title-row"><h3 class="section-title">Draf di perangkat</h3><span class="caption">${state.drafts.length} draf</span></div>
      <div class="tray">${state.drafts.length ? state.drafts.map(draft => `<button class="card card-line click-row" type="button" data-action="edit-draft" data-value="${safe(draft.id)}">
        ${tile('file-pen-line')}<span class="row-label"><span class="card-label">${safe(draft.form.label)}${draft.values?.jenis ? ' · ' + safe(draft.values.jenis) : ''}</span>
        <span class="subline draft-date">${shortDate(draft.date)} · WITA</span></span>${badge(draft.pending ? 'Tertunda' : 'Draf','warm')}${ico('chevron-right',16)}
      </button>`).join('') : emptyCard('file-pen-line','Belum ada draf')}</div></section>`,'activities-page') + tabbar();
}
function emptyCard(icon, label) {
  return `<div class="card empty-card"><p class="empty-text">${tile(icon)}<span class="card-label">${safe(label)}</span></p></div>`;
}

function visibleFields(form, values) {
  const visible = [];
  const prior = Object.create(null);
  for (const field of form.fields) {
    if (!field.when || prior[field.when] === field.value) {
      visible.push(field);
      prior[field.key] = values[field.key];
    }
  }
  return visible;
}
function fieldError(key) {
  return state.errors[key] ? `<p id="err-${safe(key)}" class="field-error">${safe(state.errors[key])}</p>` : '';
}
function numberText(value) {
  return value == null ? '' : String(value);
}
function formField(field, form) {
  const {key, label, required, type} = field;
  const value = numberText(form.values[key]);
  const title = key === 'jenis' && label === 'Kegiatan' ? 'Jenis kegiatan'
    : key === 'mulai' ? 'Mulai' : key === 'selesai' ? 'Selesai' : label;
  const mark = required ? ' <span class="required">*</span>' : '';
  const invalid = state.errors[key] ? ` aria-invalid="true" aria-describedby="err-${safe(key)}"` : '';
  const off = form.pending ? ' disabled' : '';
  if (type === 'time' || type === 'choice') {
    const isTime = type === 'time';
    return `<div class="field"><span class="field-name" id="label-${safe(key)}">${safe(title)}${mark}</span>
      <button type="button" class="control toggle" data-action="${isTime ? 'time' : 'kind'}" data-value="${safe(key)}"
        aria-labelledby="label-${safe(key)} value-${safe(key)}"${invalid}${off}>
        ${isTime ? ico('clock-3',16) : ''}<span id="value-${safe(key)}" class="${value ? '' : 'placeholder'}">${safe(value || (isTime ? 'Pilih jam' : 'Pilih kegiatan'))}</span>
        ${isTime ? '' : ico('chevron-down',16)}
      </button>${fieldError(key)}</div>`;
  }
  const prompt = type === 'number' ? 'Masukkan jumlah' : key.startsWith('nasabah_') ? 'Nama atau catatan singkat' : 'Masukkan ' + label.toLowerCase();
  return `<div class="field"><label for="field-${safe(key)}">${safe(label)}${mark}</label>
    <input class="control" id="field-${safe(key)}" data-field="${safe(key)}" maxlength="1500"
      ${type === 'number' ? 'inputmode="decimal"' : ''} placeholder="${safe(prompt)}" value="${safe(value)}"${invalid}${off}>${fieldError(key)}</div>`;
}
function formProof(proof) {
  if (!proof) return '';
  const source = proof.capture?.source;
  const status = source === 'camera' ? (proof.capture?.lat != null ? 'Waktu dan lokasi tercatat' : 'Lokasi belum tercatat')
    : source === 'pdf' ? 'PDF terlampir' : 'Foto dari galeri';
  return `<div class="file-row">${tile(source === 'pdf' ? 'file-text' : 'image','green',16)}
    <div class="row-label"><span class="card-label">${safe(proof.name ?? 'Bukti kegiatan')}</span><span class="subline">${status}</span></div>
    ${state.form.pending ? '' : iconBtn('x','Hapus bukti','remove-proof')}</div>`;
}
function formPage() {
  const form = state.form;
  const visible = visibleFields(form.form, form.values);
  const times = visible.filter(field => field.type === 'time');
  const fields = visible.filter(field => !['time','evidence'].includes(field.type));
  const evidence = visible.find(field => field.type === 'evidence');
  const date = form.pending || form.revision ? dateControl(form.date, 'form').replace('type="button"', 'type="button" disabled') : dateControl(form.date, 'form');
  return appbar(safe(form.form.label), form.saved ? 'Draf laporan' : 'Laporan baru') + page(`
    ${heading('Laporan kegiatan', 'Kolom bertanda * wajib diisi.')}
    ${notice(form.pending ? 'Menunggu konfirmasi. Coba lagi untuk memeriksa pengiriman yang sama.' : '')}
    <section><h3 class="section-title">Waktu kegiatan</h3>
      <div class="card pad"><div class="form-date">${date}</div>${times.length ? `<div class="two">${times.map(field => formField(field, form)).join('')}</div>` : ''}</div></section>
    ${fields.length ? `<section><h3 class="section-title">Rincian kegiatan</h3>
      <div class="card pad group-fields">${fields.map(field => formField(field, form)).join('')}</div></section>` : ''}
    ${evidence || form.proof ? `<section class="card pad form-proof" id="attachment">
      <div class="title-row"><h3 class="card-label">${safe(evidence?.label ?? 'Bukti dari formulir sebelumnya')}${evidence?.required ? ' <span class="required">*</span>' : ''}</h3>${ico('paperclip',17)}</div>
      <p class="subline">Foto atau PDF · Maks. 5 MB</p>${formProof(form.proof)}
      ${evidence ? `<div class="upload-actions">
        ${btn('Kamera','form-file','soft',{icon:'camera',data:'camera',disabled:form.pending})}
        ${btn('Galeri','form-file','secondary',{icon:'images',data:'gallery',disabled:form.pending})}
        ${btn('PDF','form-file','secondary',{icon:'file-text',data:'pdf',disabled:form.pending})}
      </div>${fieldError(evidence.key)}` : ''}
    </section>` : ''}
    ${form.retained && Object.keys(form.retained).length ? `<section class="card pad"><details>
      <summary>Isian tersimpan dari versi lama</summary><dl class="detail-grid">${Object.entries(form.retained).map(([key,value]) =>
        `<div><dt>${safe(key)}</dt><dd>${safe(value)}</dd></div>`).join('')}</dl></details></section>` : ''}`, 'form-page') + `<footer class="action-footer btn-row">
      ${btn('Simpan draf','save-draft','secondary',{icon:'bookmark',disabled:form.pending})}
      ${btn(form.pending ? 'Coba lagi' : 'Kirim laporan','send-report','primary',{icon:'send'})}</footer>`;
}
function breakRecord(record) {
  return `<article class="card pad rest-record">
    <div class="card-line">${tile('coffee','green')}<div class="row-label">
      <span class="card-label">${fullDate(record.date)}</span><span class="subline">${record.end ? `Total istirahat ${record.duration} menit` : 'Belum selesai'}</span>
    </div></div><div class="timeline">${[['Mulai istirahat','start'], ['Selesai istirahat','end']].map(([label,key]) =>
      `<div class="timeline-row"><span class="dot" aria-hidden="true"></span>
        <div class="row-label"><b>${label}</b><time>${record[key] ? safe(record[key]) + ' WITA' : '—'}</time></div>
        ${record[key + 'Id'] ? `<button class="text-btn" type="button" data-action="adjust" data-value="${key}/${safe(record.id)}" aria-label="Koreksi ${label.toLowerCase()}">Koreksi</button>` : ''}</div>`).join('')}
    </div></article>`;
}
function historyPage() {
  const records = state.breaks = (state.history.sessions ?? []).flatMap(row => pairs(row.events,row.work_date));
  const reports = state.history.reports ?? [];
  const corrections = state.history.corrections ?? [];
  const adjust = `<button class="text-btn" type="button" data-action="adjust">${ico('clock-3',16)} Ajukan tindakan terlewat</button>`;
  return appbar() + page(`
    ${heading('Riwayat')}${dateControl(state.historyDate,'history')}
    <section><h3 class="section-title">Riwayat istirahat</h3>
      ${records.length ? records.map(breakRecord).join('') + adjust : `<div class="card empty-card">
        <p class="empty-text"><span class="empty-icon">${ico('coffee',19)}</span><span class="card-label">Belum ada catatan istirahat</span></p>${adjust}</div>`}
      ${state.history.pending ? btn('Coba kirim ulang koreksi','retry-adjust','secondary block') : ''}
      ${corrections.length ? `<div class="tray">${corrections.map(row => `<article class="card card-line pad">
        ${tile('clock-3','warm')}<div class="row-label"><span class="card-label">Koreksi ${row.action === 'break_start' ? 'mulai' : 'selesai'} istirahat</span>
        <span class="subline">${zonedTime(row.proposed_at)} WITA${row.note ? ' · ' + safe(row.note) : ''}</span></div>${badge(row.status,statusTone(row.status))}
      </article>`).join('')}</div>` : ''}</section>
    <section><h3 class="section-title">Laporan kegiatan</h3><div class="tray">
      ${reports.length ? reports.map(report => `<button class="card card-line click-row" type="button" data-action="show-report" data-value="${safe(report.id)}">
        ${tile('clipboard-check','green')}<span class="row-label"><span class="card-label">${safe(report.label)}</span>
          <span class="subline">${shortDate(report.work_date)} · WITA</span></span>${badge(report.status,statusTone(report.status))}${ico('chevron-right',16)}</button>`).join('')
      : emptyCard('clipboard-list','Belum ada laporan pada tanggal ini')}</div></section>`,'history-page') + tabbar();
}
function evidenceMetadata(meta) {
  if (meta?.source !== 'camera' || !meta.captured_at) return '';
  const location = meta.lat == null ? 'Lokasi belum tercatat'
    : `${Number(meta.lat).toFixed(5)}, ${Number(meta.lon).toFixed(5)} · ±${Math.round(meta.accuracy)} m`;
  const date = new Intl.DateTimeFormat('sv-SE',{timeZone:'Asia/Makassar'}).format(fromInstant(meta.captured_at));
  return `<div class="ev-meta"><span>${ico('clock-3',15)} ${shortDate(date)} · ${timeFormat.format(fromInstant(meta.captured_at))} WITA</span>
    <span>${ico('map-pin',15)} ${safe(location)}</span></div>`;
}
function revisionCard(rev) {
  const entries = rev.fields.filter(field => rev.payload[field.key] != null);
  return `<section class="card report-card">
    <div class="title-row"><h3 class="section-title">Rincian laporan</h3>${badge('Versi ' + rev.version)}</div>
    <dl class="detail-grid">${entries.map(field => `<div><dt>${safe(field.key === 'jenis' ? 'Jenis kegiatan' : field.label)}</dt>
      <dd>${safe(rev.payload[field.key])}${field.type === 'time' ? ' WITA' : field.key === 'debitur' ? ' orang' : ''}</dd></div>`).join('')}</dl>
    ${rev.note ? notice('Catatan kepala tim · ' + rev.note) : ''}</section>
    ${rev.file_id ? `<section><h3 class="section-title">Bukti kegiatan</h3><article class="card pad evidence-preview">
      ${rev.mime === 'application/pdf'
        ? `<a class="card-line click-row" href="${web.base}/bukti/${encodeURIComponent(rev.file_id)}">${tile('file-text')}<span class="row-label"><span class="card-label">PDF terlampir</span><span class="subline">Lihat dokumen laporan</span></span>${ico('chevron-right',17)}</a>`
        : `<button class="card-line click-row" style="border:0;background:none;padding:0" type="button" data-action="view-proof" data-value="${safe(rev.file_id)}">
          ${tile('image','green')}<span class="row-label"><span class="card-label">Foto kegiatan</span><span class="subline">Lihat bukti</span></span>${ico('chevron-right',17)}
        </button>`}${evidenceMetadata(rev.capture)}</article></section>` : ''}`;
}
function reportPage() {
  const report = state.report;
  const latest = report.revisions[0];
  return appbar('Detail laporan',safe(report.label)) + page(`
    ${heading(safe(latest?.payload?.jenis ?? report.label),safe(fullDate(report.work_date)),badge(report.status,statusTone(report.status),'check-circle-2'))}
    ${report.revisions.map(revisionCard).join('')}
    ${report.status === 'Perlu revisi' ? btn('Perbaiki dan kirim ulang','revise','primary block',{icon:'file-pen-line'}) : ''}`, 'detail-page');
}
function stationeryPage() {
  const items = Object.entries(state.items);
  return appbar() + page(`
    ${heading('ATK','Pengajuan alat tulis kantor.')}
    <section><h3 class="section-title">Buat pengajuan</h3><article class="card pad stack">
      ${state.atkPending ? notice('Pengajuan menunggu konfirmasi koneksi.') : `
        <div class="field"><span class="field-name">Barang</span>
          ${items.length ? `<div class="atk-items">${items.map(([id,qty]) => {
            const product = stockById(id);
            return `<div class="card-line atk-item">${tile(product.icon,'green',15)}
              <span class="row-label"><b class="card-label">${safe(product.label)}</b><span class="subline">${qty} ${safe(product.unit)} · ${safe(product.code)}</span></span>
              ${iconBtn('pencil','Ubah jumlah ' + product.label,'stock',id)}${iconBtn('x','Hapus ' + product.label,'remove-item',id)}</div>`;
          }).join('')}</div>` : ''}
          ${btn(items.length ? 'Tambah barang' : 'Pilih barang','stock','secondary pick-item',{icon:'plus'})}
        </div><div class="field"><label for="stationery-note">Catatan kebutuhan <span class="caption">(opsional)</span></label>
          <textarea class="control" id="stationery-note" data-field="atk-note" maxlength="500" placeholder="Tulis catatan untuk pengajuan">${safe(state.note)}</textarea>
          <p class="caption counter" id="note-counter">${state.note.length}/500</p>
        </div>`}
      ${btn(state.atkPending ? 'Coba kirim lagi' : 'Kirim pengajuan','send-request','primary block',{icon:'send',disabled:!state.atkPending && !items.length})}
    </article></section>
    <section><div class="atk-history-heading"><h3 class="section-title">Pengajuan saya</h3>
      <select class="control" aria-label="Status pengajuan ATK" data-atk-status>
        ${['','Menunggu','Disetujui','Ditolak'].map(status => `<option value="${status}" ${status===state.atkStatus?'selected':''}>${status || 'Semua status'}</option>`).join('')}
      </select></div>
      ${state.requests.length ? state.requests.map(request => `<article class="card card-line pad request-row">${tile('clipboard-check','green')}
        <span class="row-label"><span class="card-label">${request.items.length} jenis barang</span>
          <span class="subline">${safe(request.items.map(item => `${item.name} × ${item.quantity}`).join(' · '))}</span>
          <span class="subline">${shortDate(new Intl.DateTimeFormat('sv-SE',{timeZone:'Asia/Makassar'}).format(fromInstant(request.created_at)))}</span>
          ${request.unit_name ? `<span class="subline">${safe(request.unit_name)}</span>` : ''}
          ${request.note ? `<span class="subline">${safe(request.note)}</span>` : ''}
          ${request.decision_note ? `<span class="subline">${safe(request.decision_note)}</span>` : ''}
        </span>${badge(request.status,statusTone(request.status))}</article>`).join('')
        : `<div class="card blank"><span class="empty-icon">${ico('inbox',19)}</span><p class="card-label">Belum ada pengajuan</p></div>`}
      ${state.requestPage < state.requestPages ? btn('Muat riwayat lagi','atk-more','secondary block') : ''}
    </section>`,'atk-page') + tabbar();
}
const screens = {today:todayPage, activities:activitiesPage, form:formPage, history:historyPage,
  report:reportPage, stationery:stationeryPage};

function adjustmentDialog(sheet) {
  return [sheet.record ? 'Koreksi waktu istirahat' : 'Ajukan tindakan terlewat', `<div class="sheet-stack">
    <p class="subline">${fullDate(state.historyDate)} · WITA</p>
    ${sheet.record ? `<p class="card-label">${sheet.action === 'start' ? 'Mulai istirahat' : 'Selesai istirahat'}</p>`
      : `<div class="field"><label for="adjust-action">Tindakan</label><select id="adjust-action" class="control" data-sheet-field="action">
      <option value="start"${sheet.action === 'start' ? ' selected' : ''}>Mulai istirahat</option>
      <option value="end"${sheet.action === 'end' ? ' selected' : ''}>Selesai istirahat</option></select></div>`}
    <div class="field"><label for="adjust-time">Waktu usulan (WITA)</label>
      <input id="adjust-time" class="control" type="time" data-sheet-field="time" value="${safe(sheet.time)}"></div>
    <div class="field"><label for="adjust-note">Alasan <span class="required">*</span></label>
      <input id="adjust-note" class="control" maxlength="1000" data-sheet-field="reason" value="${safe(sheet.reason)}" placeholder="Tulis alasan singkat"></div>
    <p id="sheet-error" class="field-error" aria-live="polite"></p></div>`,dialogFooter('Ajukan','commit-adjust')];
}
function optionsList(options, picked, action) {
  return `<div class="sheet-stack">${options.map(({value,label,icon,color}) => `<button class="choice${picked === value ? ' selected' : ''}"
    type="button" data-action="${action}" data-value="${safe(value)}">
    ${tile(icon,color)}<span class="row-label card-label">${safe(label)}</span>${ico(picked === value ? 'check' : 'chevron-right',16)}</button>`).join('')}</div>`;
}
const sheetViews = {
  date: dateDialog,
  time: timeDialog,
  stock: stockDialog,
  adjust: adjustmentDialog,
  kind: ({field}) => ['Pilih jenis kegiatan', optionsList(field.options.map(label =>
    ({value:label,label,...category(label)})), state.form.values[field.key], 'commit-kind'), ''],
  form: () => ['Pilih kegiatan', optionsList(state.forms.map(form =>
    ({value:form.type_id,label:form.label,icon:'clipboard-list',color:'green'})), '', 'select-form'), ''],
  profile: () => ['Profil petugas', `<div class="card-line card pad">
    <span class="avatar" aria-hidden="true">${safe(initials())}</span><div class="row-label"><strong>${safe(state.user.name || 'Petugas')}</strong>
    <span class="subline">Bank Kotabaru${state.user.team ? ' · ' + safe(state.user.team) : ''}</span></div></div>
    <p class="appearance-title" id="appearance-title">Tampilan aplikasi</p>
    <div class="appearance-options" role="group" aria-labelledby="appearance-title">${[['light','Terang'],['dark','Gelap']].map(([mode,label]) =>
      `<button type="button" class="choice${appearance() === mode ? ' selected' : ''}"
        data-action="appearance" data-value="${mode}" aria-pressed="${appearance() === mode}">${label}</button>`).join('')}</div>`,
    dialogFooter('Keluar akun','logout')],
  proof: ({src,meta}) => ['Bukti kegiatan', `<img class="picture-in-sheet" src="${safe(src)}" alt="Foto kegiatan">${evidenceMetadata(meta)}`,
    `<div class="sheet-foot">${btn('Tutup','dismiss','secondary block')}</div>`],
};
function updateStockControls() {
  const sheet = state.sheet;
  const input = overlays.querySelector('#quantity');
  if (!input) return;
  const quantity = Number(sheet.qty);
  const max = stockLimit(sheet.id);
  const invalid = !Number.isInteger(quantity) || quantity < 1 || quantity > max;
  input.setAttribute('aria-invalid', String(invalid));
  overlays.querySelector('[data-action="step-stock"][data-value="-1"]').disabled = quantity <= 1;
  overlays.querySelector('[data-action="step-stock"][data-value="1"]').disabled = quantity >= max;
  overlays.querySelector('#stock-error').textContent = invalid
    ? (max ? `Masukkan 1 hingga ${max} ${stockById(sheet.id).unit}.` : 'Stok barang belum tersedia.') : '';
}
function popupError(message) {
  const target = overlays.querySelector('#sheet-error');
  if (target) target.textContent = message;
  else notify(message,true);
}
async function openForm(args, parent = state.screen) {
  const data = await call('form-open', args);
  state.formParent = parent;
  state.form = {...data, saved:Boolean(args.id)};
  state.errors = {};
  go('form');
}
async function openReport(id) {
  state.report = await call('report',{id});
  go('report');
}
function formInput() {
  const {id,date,values} = state.form;
  return {id,date,values};
}
async function editEvidence(action, kind) {
  const next = await call(action,{...formInput(),kind});
  state.form = {...next,saved:!next.localOnly};
  state.errors = {};
  redraw();
}
async function submitReport() {
  const form = state.form;
  const errors = Object.create(null);
  if (!form.pending) {
    for (const field of visibleFields(form.form, form.values)) {
      const value = field.type === 'evidence' ? form.proof?.name : form.values[field.key];
      if (field.required && !String(value ?? '').trim()) errors[field.key] = `Lengkapi ${field.label.toLowerCase()}.`;
      const numeric = String(value ?? '').trim().replace(',','.');
      if (field.type === 'number' && numeric) {
        if (!/^-?\d+(?:[.]\d+)?$/.test(numeric) || (field.key === 'debitur' && (!Number.isInteger(Number(numeric)) || Number(numeric) < 1))) {
          errors[field.key] = 'Masukkan jumlah yang valid.';
        } else {
          form.values[field.key] = numeric;
        }
      }
    }
    if (form.values.mulai && form.values.selesai && form.values.selesai < form.values.mulai) {
      errors.selesai = 'Waktu selesai mendahului waktu mulai.';
    }
  }
  state.errors = errors;
  if (Object.keys(errors).length) {
    redraw();
    const field = app.querySelector('[aria-invalid="true"]') ?? app.querySelector('#attachment');
    field?.scrollIntoView({block:'nearest'});
    notify('Lengkapi bagian yang ditandai.',true);
    return;
  }
  const result = await call('form-submit',formInput());
  if (!result.report) {
    state.form = {...result.form,saved:true};
    redraw();
    notify(result.error ?? 'Versi formulir diperbarui. Periksa isian sebelum mengirim ulang.',true);
    return;
  }
  state.historyDate = form.date;
  state.form = null;
  try {
    await openReport(result.report.id);
    notify('Laporan kegiatan tercatat.');
  } catch (error) {
    go('history');
    notify('Laporan sudah dikirim. Muat ulang riwayat untuk melihat rincian.');
  }
}
function navigateBack() {
  if (state.sheet) closeSheet();
  else if (state.screen === 'form') go(state.formParent);
  else if (state.screen === 'report') go('history');
  else if (state.screen !== 'today') go('today');

}

const actions = {
  tab: go,
  back: () => navigateBack(),
  dismiss: () => closeSheet(),
  profile: () => openSheet({type:'profile'}),
  logout: () => call('logout'),
  appearance: async mode => {
    document.documentElement.dataset.appearance = await call('set-appearance',{mode});
    drawSheet(`[data-action="appearance"][data-value="${mode}"]`);
  },
  refresh: async value => {
    await loaders[value]();
  },
  break: async () => {
    try {
      const expected = state.home.attendance?.available?.[0];
      if (await call('break',{expected})) notify('Waktu istirahat tercatat.');
    } finally {
      await loaders.today();
    }
  },
  'new-report': async () => {
    if (!state.forms.length) await loaders.activities();
    if (!state.forms.length) throw new Error(state.catalogError ?? 'Belum ada formulir yang tersedia untuk tim Anda.');
    if (state.forms.length === 1) await openForm({type:state.forms[0].type_id});
    else openSheet({type:'form'});
  },
  'select-form': value => openForm({type:value}),
  'edit-draft': value => openForm({id:value}),
  'save-draft': async () => {
    await call('form-save',formInput());
    state.form = null;
    go('activities');
    notify('Draf tersimpan di perangkat.');
  },
  'send-report': submitReport,
  'form-file': value => editEvidence('form-file', value),
  'remove-proof': () => editEvidence('form-remove'),
  'show-report': openReport,
  'view-proof': async id => {
    const revision = state.report.revisions.find(row => row.file_id === id);
    const src = await call('proof',{id});
    if (!src?.startsWith('blob:')) throw new Error('Foto bukti tidak dapat dibuka.');
    openSheet({type:'proof',src,meta:revision.capture});
  },
  revise: async () => {
    state.form = {...await call('form-revise',{id:state.report.id}),saved:true};
    state.errors = {};
    state.formParent = 'report';
    go('form');
  },
  time: key => {
    const field = state.form.form.fields.find(item => item.key === key);
    const [hour,minuteValue] = (state.form.values[key] || minute()).split(':');
    openSheet({type:'time', key, label:field.label.replace(/^Waktu /i,''), hour, minute:minuteValue});
  },
  'now-time': () => {
    const [hour,minuteValue] = minute().split(':');
    Object.assign(state.sheet,{hour,minute:minuteValue});
    overlays.querySelector('#hour').value = hour;
    overlays.querySelector('#minute').value = minuteValue;
    popupError('');
  },
  'commit-time': () => {
    const {key,hour,minute: value} = state.sheet;
    if (!hour || !value || Number(hour) > 23 || Number(value) > 59) return popupError('Gunakan jam 00–23 dan menit 00–59.');
    state.form.values[key] = hour.padStart(2,'0') + ':' + value.padStart(2,'0');
    delete state.errors[key];
    delete state.errors.selesai;
    closeSheet(false);
    redraw();
  },
  kind: key => openSheet({type:'kind',field:state.form.form.fields.find(field => field.key === key)}),
  'commit-kind': value => {
    const {key} = state.sheet.field;
    state.form.values[key] = value;
    delete state.errors[key];
    closeSheet(false);
    redraw();
  },
  date: source => {
    const date = source === 'form' ? state.form.date : state[source + 'Date'];
    const [year,month] = date.split('-').map(Number);
    openSheet({type:'date',source,date,year,month:month - 1});
  },
  month: value => {
    const {year,month} = state.sheet;
    const date = new Date(Date.UTC(year,month + Number(value),1));
    Object.assign(state.sheet,{year:date.getUTCFullYear(),month:date.getUTCMonth()});
    drawSheet();
  },
  'pick-date': value => {
    state.sheet.date = value;
    drawSheet(`[data-action="pick-date"][data-value="${value}"]`);
  },
  'commit-date': async () => {
    const {source,date} = state.sheet;
    if (source === 'form' && date > today()) {
      notify('Pilih tanggal kegiatan sampai hari ini.',true);
      return;
    }
    closeSheet(false);
    if (source === 'form') {
      state.form.date = date;
    } else {
      state[source + 'Date'] = date;
      state[source] = {};
      redraw();
      await loaders[source]();
    }
    redraw();
  },
  adjust: value => {
    const [action,id] = (value || 'start/').split('/');
    const record = state.breaks.find(row => row.id === id);
    openSheet({type:'adjust',record,action,time:record?.[action] || minute(),reason:''});
  },
  'commit-adjust': async () => {
    const {record,action,time,reason} = state.sheet;
    if (!time || reason.trim().length < 3) return popupError('Isi waktu dan alasan minimal 3 karakter.');
    try {
      await call('correction',{work_date:state.historyDate,action:action === 'start' ? 'break_start' : 'break_end',
        event_id:record?.[action + 'Id'],time,reason:reason.trim()});
      closeSheet(false);
      notify('Permintaan koreksi dikirim.');
    } catch (error) {
      popupError(error.message);
      throw error;
    } finally {
      await loaders.history();
    }
  },
  'retry-adjust': async () => {
    await call('correction');
    await loaders.history();
    notify('Permintaan koreksi dikirim.');
  },
  stock: value => {
    const next = value || state.stock.find(({id}) => !hasOwn(state.items,id) && stockLimit(id) > 0)?.id || '';
    openSheet({type:'stock',id:next,qty:value ? String(state.items[value]) : '1',edit:Boolean(value)});
  },
  'choose-stock': value => {
    Object.assign(state.sheet,{id:value,qty:'1'});
    drawSheet();
  },
  'step-stock': value => {
    const {id,qty} = state.sheet;
    const adjusted = Math.min(stockLimit(id),Math.max(1,Number(qty) + Number(value)));
    state.sheet.qty = String(adjusted);
    overlays.querySelector('#quantity').value = adjusted;
    updateStockControls();
  },
  'commit-stock': () => {
    const {id,qty} = state.sheet;
    if (Number(qty) < 1 || Number(qty) > stockLimit(id)) return updateStockControls();
    if (!hasOwn(state.items,id) && Object.keys(state.items).length >= 30) {
      notify('Maksimal 30 jenis barang dalam satu pengajuan.',true);
      return;
    }
    state.items[id] = Number(qty);
    closeSheet(false);
    redraw();
  },
  'remove-item': value => {
    delete state.items[value];
    redraw();
  },
  'send-request': async () => {
    const items = Object.entries(state.items).map(([id,quantity]) => ({item_id:Number(id),quantity}));
    if (!state.atkPending && !items.length) return;
    try {
      await call('atk-submit',{items,note:state.note.trim() || null});
      state.items = Object.create(null);
      state.note = '';
      state.atkStatus = '';
      notify('Pengajuan ATK sudah diterima.');
    } finally {
      await loaders.stationery();
    }
  },
  'atk-more': async () => {
    const next = state.requestPage + 1;
    const response = await call('atk-page',{page:next,status:state.atkStatus});
    const ids = new Set(state.requests.map(row => row.id));
    state.requests.push(...response.data.filter(row => !ids.has(row.id)));
    state.requestPage = next;
    state.requestPages = response.meta.last_page;
    redraw();
  }
};
document.addEventListener('click', async event => {
  if (actionBusy) return;
  if (event.target.matches('[data-sheet-backdrop]')) {
    closeSheet();
    return;
  }
  const button = event.target.closest('button[data-action]');
  const handler = actions[button?.dataset.action];
  if (!button || button.disabled || typeof handler !== 'function') return;
  actionBusy = true;
  button.setAttribute('aria-busy','true');
  try {
    await handler(button.dataset.value);
  } catch (error) {
    notify(error.message,true);
    if (state.sheet) popupError(error.message);
  } finally {
    button.removeAttribute('aria-busy');
    actionBusy = false;
  }
});
document.addEventListener('input', event => {
  const input = event.target;
  const {field,sheetField} = input.dataset;
  if (sheetField && state.sheet) {
    if (['hour','minute','qty'].includes(sheetField)) input.value = input.value.replace(/\D/g,'');
    state.sheet[sheetField] = input.value;
    if (sheetField === 'qty') updateStockControls();
  } else if (field === 'atk-note') {
    state.note = input.value;
    app.querySelector('#note-counter').textContent = `${state.note.length}/500`;
  } else if (field && state.form) {
    state.form.values[field] = input.value;
  }
});
document.addEventListener('change', async event => {
  const select = event.target;
  if (select.matches('[data-atk-status]')) {
    if (actionBusy) {
      select.value = state.atkStatus;
      return;
    }
    actionBusy = true;
    select.disabled = true;
    try {
      await loaders.stationery(select.value);
    } finally {
      if (select.isConnected) {
        select.disabled = false;
        select.value = state.atkStatus;
        if (state.screen === 'stationery') redraw();
      }
      actionBusy = false;
    }
    return;
  }
  const field = event.target.dataset.sheetField;
  if (field && state.sheet) state.sheet[field] = event.target.value;
});
document.addEventListener('keydown', event => {
  if (!state.sheet || event.key !== 'Escape' || actionBusy) return;
  event.preventDefault();
  closeSheet();
});

async function start() {
  const {screen, selected} = web;
  if (screen === 'stationery') state.atkStatus = selected;
  go(loaders[screen] ? screen : screen === 'form' ? 'activities' : screen === 'today' ? 'today' : 'history');
  void call('identify').then(user => {
    state.user = user;
    if (!state.sheet && !actionBusy) redraw();
  }).catch(error => notify(error.message,true));
  if (!['form', 'report', 'revision'].includes(screen)) return;
  actionBusy = true;
  try {
    if (screen === 'form') await openForm({type:selected});
    else {
      await openReport(selected);
      if (screen === 'revision') await actions.revise();
    }
  } catch (error) {
    notify(error.message,true);
  } finally {
    actionBusy = false;
  }
}
void start();
setInterval(() => {
  const dashboard = app.querySelector('[data-live-clock]');
  const duration = app.querySelector('[data-rest-duration]');
  if (dashboard) dashboard.textContent = clock();
  if (duration) duration.textContent = durationMinutes({startedAt:Number(duration.dataset.restDuration)}) + ' mnt';
  if (state.screen === 'today' && state.day !== today() && !actionBusy && !state.sheet) void loaders.today();
},1000);

})();
