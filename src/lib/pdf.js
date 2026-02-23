const fs = require('fs');
const path = require('path');
const PDFDocument = require('pdfkit');

function mmToPt(mm) {
  return (mm * 72) / 25.4;
}

function makePdfBuffer(boletas, config) {
  return new Promise((resolve, reject) => {
    const width = mmToPt(200);
    const height = mmToPt(57.3);
    const bgPath = path.join(process.cwd(), 'ticket_bg.png');

    const doc = new PDFDocument({ autoFirstPage: false, size: [width, height], layout: 'landscape', margin: 0 });
    const chunks = [];

    doc.on('data', (chunk) => chunks.push(chunk));
    doc.on('end', () => resolve(Buffer.concat(chunks)));
    doc.on('error', reject);

    for (const b of boletas) {
      const d = { ...config, ...b };
      doc.addPage({ size: [width, height], margin: 0 });

      if (fs.existsSync(bgPath)) {
        doc.image(bgPath, 0, 0, { width, height });
      } else {
        doc.rect(0, 0, width, height).fill('#111111');
      }

      const left = width * 0.36;
      const right = width * 0.77;
      const center = (left + right) / 2;
      const col = (right - left) / 3;

      doc.fillColor('#c81414').font('Helvetica-Bold').fontSize(11)
        .text((d.nombre_cine || 'CINE REGIO').toUpperCase(), left, 14, { width: right - left, align: 'center' });

      doc.strokeColor('#701111').lineWidth(1).moveTo(left, 28).lineTo(right, 28).stroke();

      doc.fillColor('#9f9f9f').font('Helvetica').fontSize(8)
        .text((d.titulo_evento || 'TICKET DE PELICULA').toUpperCase(), left, 31, { width: right - left, align: 'center' });

      const movie = (d.pelicula || 'NOMBRE DE LA PELICULA').toUpperCase();
      doc.fillColor('#ffffff').font('Helvetica-Bold').fontSize(movie.length > 30 ? 12 : 15)
        .text(movie, left, 42, { width: right - left, align: 'center' });

      doc.strokeColor('#555').lineWidth(0.7).moveTo(left, 58).lineTo(right, 58).stroke();

      drawField(doc, 'FECHA', d.fecha_funcion || '-', left, 66, col);
      drawField(doc, 'HORA', d.hora_funcion || '-', left + col, 66, col);
      drawField(doc, 'COSTO', d.costo || '-', left + (col * 2), 66, col);

      doc.strokeColor('#555').lineWidth(0.7).moveTo(left, 96).lineTo(right, 96).stroke();

      const codigoFmt = String(d.codigo || '00000000').replace(/(.{2})/g, '$1 ').trim();
      doc.fillColor('#d61c1c').font('Helvetica-Bold').fontSize(24)
        .text(codigoFmt, left, 101, { width: right - left, align: 'center' });

      const serie = d.numero_serie || 'A000';
      doc.fillColor('#8a8a8a').font('Helvetica').fontSize(6)
        .text(`CODIGO DE BOLETA | SERIE: ${serie} | ${(d.nombre_cine || 'CINE REGIO')}`, left, 132, {
          width: right - left,
          align: 'center'
        });
    }

    doc.end();
  });
}

function drawField(doc, label, value, x, y, width) {
  doc.fillColor('#9f9f9f').font('Helvetica').fontSize(6).text(label, x, y, { width, align: 'left' });
  doc.fillColor('#ffffff').font('Helvetica-Bold').fontSize(10).text(String(value), x, y + 9, { width, align: 'left' });
}

module.exports = { makePdfBuffer };
