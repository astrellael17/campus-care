
import { jsPDF } from "jspdf";

/* ============================================================
   CAMPUSCARE - HASIL PEMERIKSAAN AWAL
   FILE: resources/js/hasil-dass.js

   FITUR:
   1. PDF A4 portrait, tepat dua halaman
   2. Desain dokumen biru CampusCare
   3. Seluruh data berasal dari hasilPdfData
   4. Unduh PDF berdasarkan ID pemeriksaan
   5. Grafik skor website tetap berjalan
   6. Toast sukses 3 detik tetap berjalan

   TIDAK MENGUBAH:
   - Rumus skor
   - Kategori pemeriksaan
   - Jawaban pengguna
   - Route dan database
   ============================================================ */

const PDF_COLOR = {
    primary: [0, 103, 193],
    navy: [0, 49, 91],
    ink: [13, 35, 72],
    text: [43, 62, 88],
    muted: [91, 113, 143],
    white: [255, 255, 255],
    soft: [235, 245, 255],
    softHeader: [218, 234, 252],
    border: [172, 209, 249],
    grid: [206, 225, 246],
    alternate: [248, 251, 255],
    depression: [169, 217, 176],
    anxiety: [243, 217, 140],
    stress: [0, 103, 193],
    greenBadge: [197, 236, 204],
    yellowBadge: [255, 231, 155],
    orangeBadge: [255, 220, 176],
    redBadge: [255, 195, 190],
    purpleBadge: [237, 205, 226]
};

const PDF_SIZE = {
    width: 210,
    height: 297,
    left: 12,
    right: 198,
    content: 186,
    footerTop: 287
};

const ASPEK = ["Depresi", "Kecemasan", "Stres"];


/* ============================================================
   1. HELPER PDF
   ============================================================ */

function pdfFill(pdf, color) {
    pdf.setFillColor(...color);
}

function pdfStroke(pdf, color) {
    pdf.setDrawColor(...color);
}

function pdfTextColor(pdf, color = PDF_COLOR.ink) {
    pdf.setTextColor(...color);
}

function pdfFont(pdf, size = 9, bold = false) {
    pdf.setFont("helvetica", bold ? "bold" : "normal");
    pdf.setFontSize(size);
}

function cleanText(value) {
    return String(value ?? "")
        .replace(/\r\n/g, "\n")
        .replace(/[\u2018\u2019]/g, "'")
        .replace(/[\u201C\u201D]/g, '"')
        .replace(/[\u2013\u2014]/g, "-")
        .replace(/\u00a0/g, " ");
}

function writeText(pdf, value, x, y, options = {}) {
    pdfFont(
        pdf,
        options.size ?? 9,
        options.bold ?? false
    );

    pdfTextColor(
        pdf,
        options.color ?? PDF_COLOR.ink
    );

    pdf.text(cleanText(value), x, y, {
        align: options.align ?? "left"
    });
}

function wrapText(
    pdf,
    value,
    width,
    size = 8,
    bold = false
) {
    pdfFont(pdf, size, bold);

    return pdf.splitTextToSize(
        cleanText(value),
        width
    );
}

function writeParagraph(
    pdf,
    value,
    x,
    y,
    width,
    options = {}
) {
    const size = options.size ?? 8;
    const lineHeight = options.lineHeight ?? 3.6;
    const lines = wrapText(
        pdf,
        value,
        width,
        size,
        options.bold ?? false
    );

    pdfFont(pdf, size, options.bold ?? false);
    pdfTextColor(
        pdf,
        options.color ?? PDF_COLOR.text
    );

    lines.forEach((line, index) => {
        pdf.text(line, x, y + index * lineHeight);
    });

    return y + lines.length * lineHeight;
}

function roundedBox(
    pdf,
    x,
    y,
    width,
    height,
    options = {}
) {
    pdfFill(
        pdf,
        options.fill ?? PDF_COLOR.white
    );

    pdfStroke(
        pdf,
        options.border ?? PDF_COLOR.border
    );

    pdf.setLineWidth(options.lineWidth ?? 0.25);

    const radius = options.radius ?? 2;

    pdf.roundedRect(
        x,
        y,
        width,
        height,
        radius,
        radius,
        options.noBorder ? "F" : "FD"
    );
}

function drawLine(pdf, x1, y1, x2, y2, color) {
    pdfStroke(pdf, color ?? PDF_COLOR.border);
    pdf.setLineWidth(0.25);
    pdf.line(x1, y1, x2, y2);
}

function categoryColor(value) {
    const category = String(value ?? "")
        .trim()
        .toLowerCase();

    const colors = {
        "normal": PDF_COLOR.greenBadge,
        "ringan": PDF_COLOR.yellowBadge,
        "sedang": PDF_COLOR.orangeBadge,
        "berat": PDF_COLOR.redBadge,
        "sangat berat": PDF_COLOR.purpleBadge
    };

    return colors[category] ?? PDF_COLOR.softHeader;
}

function aspectColor(name) {
    const colors = {
        "Depresi": PDF_COLOR.depression,
        "Kecemasan": PDF_COLOR.anxiety,
        "Stres": PDF_COLOR.stress
    };

    return colors[name] ?? PDF_COLOR.primary;
}


/* ============================================================
   2. VALIDASI DATA DARI BLADE
   ============================================================ */

function validatePdfData(data) {
    if (!data || typeof data !== "object" || !data.id) {
        throw new Error(
            "Data hasil pemeriksaan tidak tersedia."
        );
    }

    if (
        !Array.isArray(data.subskala) ||
        data.subskala.length !== 3
    ) {
        throw new Error(
            "Data tiga subskala pemeriksaan tidak lengkap."
        );
    }

    if (
        !Array.isArray(data.pertanyaan) ||
        data.pertanyaan.length !== 21
    ) {
        throw new Error(
            "Daftar 21 pertanyaan tidak lengkap."
        );
    }

    if (
        !data.jawaban ||
        typeof data.jawaban !== "object"
    ) {
        throw new Error(
            "Data jawaban pemeriksaan tidak ditemukan."
        );
    }

    const names = new Set();
    let total = 0;

    data.subskala.forEach(item => {
        const name = String(item.nama ?? "");
        const score = Number(item.skor);

        if (
            !ASPEK.includes(name) ||
            names.has(name) ||
            !Number.isInteger(score) ||
            score < 0 ||
            score > 42 ||
            !String(item.kategori ?? "").trim()
        ) {
            throw new Error(
                "Skor atau kategori pemeriksaan tidak valid."
            );
        }

        names.add(name);
        total += score;
    });

    if (total !== Number(data.total)) {
        throw new Error(
            "Total skor tidak sesuai dengan data pemeriksaan."
        );
    }

    const questionNumbers = new Set();

    data.pertanyaan.forEach(question => {
        const number = Number(question.number);

        if (
            !Number.isInteger(number) ||
            number < 1 ||
            number > 21 ||
            questionNumbers.has(number) ||
            !String(question.text ?? "").trim()
        ) {
            throw new Error(
                "Data pertanyaan pemeriksaan tidak valid."
            );
        }

        questionNumbers.add(number);

        const answer = data.jawaban[String(number)];

        if (
            answer === null ||
            answer === undefined ||
            ![0, 1, 2, 3].includes(Number(answer))
        ) {
            throw new Error(
                `Jawaban pertanyaan nomor ${number} tidak valid.`
            );
        }
    });

    return true;
}


/* ============================================================
   3. MEMUAT LOGO CAMPUSCARE
   ============================================================ */

function loadCampusCareLogo() {
    const favicon = document.querySelector(
        'link[rel="icon"]'
    );

    const source = favicon?.href;

    if (!source) {
        return Promise.resolve(null);
    }

    return new Promise(resolve => {
        const image = new Image();

        image.onload = () => resolve(image);
        image.onerror = () => resolve(null);

        image.src = source;
    });
}


/* ============================================================
   4. HEADER PDF
   ============================================================ */

function drawHeader(pdf, logo) {
    let logoAdded = false;

    if (logo) {
        try {
            const originalWidth =
                logo.naturalWidth || logo.width;

            const originalHeight =
                logo.naturalHeight || logo.height;

            if (originalWidth <= 0 || originalHeight <= 0) {
                throw new Error("Dimensi logo tidak valid.");
            }

            // Ukuran maksimum logo
            const maxWidth = 14;
            const maxHeight = 14;

            // Mempertahankan proporsi asli logo
            const scale = Math.min(
                maxWidth / originalWidth,
                maxHeight / originalHeight
            );

            const logoWidth = originalWidth * scale;
            const logoHeight = originalHeight * scale;

            // Posisi logo agar sejajar dengan tulisan header
            const logoX = 12 + (maxWidth - logoWidth) / 2;
            const logoY = 5.8 + (maxHeight - logoHeight) / 2;

            pdf.addImage(
                logo,
                "PNG",
                logoX,
                logoY,
                logoWidth,
                logoHeight
            );

            logoAdded = true;

        } catch (error) {
            console.warn(
                "Logo PDF tidak berhasil dimuat:",
                error
            );
        }
    }

    if (!logoAdded) {
        pdfFill(pdf, PDF_COLOR.primary);
        pdf.circle(19, 12.8, 6, "F");

        writeText(pdf, "C", 19, 15.8, {
            size: 14,
            bold: true,
            color: PDF_COLOR.white,
            align: "center"
        });
    }

    writeText(pdf, "CampusCare", 28, 13.9, {
        size: 17,
        bold: true,
        color: PDF_COLOR.ink
    });

    writeText(
        pdf,
        "Dokumen Internal - CampusCare",
        28,
        19,
        {
            size: 8.4,
            color: PDF_COLOR.ink
        }
    );

    drawLine(
        pdf,
        12,
        23,
        198,
        23,
        PDF_COLOR.primary
    );

    pdfStroke(pdf, PDF_COLOR.primary);
    pdf.setLineWidth(0.65);
    pdf.line(12, 23, 198, 23);
}


/* ============================================================
   5. JUDUL HALAMAN
   ============================================================ */

function drawPageTitle(pdf, title, subtitle) {
    writeText(pdf, title, 105, 32.4, {
        size: title.length > 27 ? 15.5 : 17,
        bold: true,
        color: PDF_COLOR.ink,
        align: "center"
    });

    writeText(pdf, subtitle, 105, 39, {
        size: 9,
        color: PDF_COLOR.ink,
        align: "center"
    });
}



/* ============================================================
   6. JUDUL BAGIAN PDF
   ============================================================ */

function drawSectionTitle(pdf, title, y, icon = "bar") {

    roundedBox(
        pdf,
        12,
        y,
        186,
        7,
        {
            fill: PDF_COLOR.softHeader,
            border: PDF_COLOR.softHeader,
            radius: 2,
            noBorder: true
        }
    );

    pdfFill(pdf, PDF_COLOR.primary);
    pdfStroke(pdf, PDF_COLOR.primary);

    if (icon === "bar") {

        // Ikon grafik batang

        pdf.rect(16, y + 3.4, 1.5, 2.1, "F");
        pdf.rect(18.3, y + 2.3, 1.5, 3.2, "F");
        pdf.rect(20.6, y + 1.2, 1.5, 4.3, "F");

    } else if (icon === "check") {

        // Ikon centang rekomendasi

        drawCheck(pdf, 19, y + 3.7, 0.7);

    } else if (icon === "document") {

        // Ikon clipboard Kesimpulan Hasil

        pdfStroke(pdf, PDF_COLOR.primary);
        pdf.setLineWidth(0.42);

        // Bingkai clipboard
        pdf.roundedRect(
            17.0,
            y + 1.35,
            4.7,
            4.9,
            0.45,
            0.45,
            "S"
        );

        // Penjepit clipboard
        pdfFill(pdf, PDF_COLOR.primary);

        pdf.roundedRect(
            18.15,
            y + 0.83,
            2.4,
            1.25,
            0.35,
            0.35,
            "F"
        );

        // Tiga garis dokumen
        pdfStroke(pdf, PDF_COLOR.primary);
        pdf.setLineWidth(0.3);

        pdf.line(
            17.85,
            y + 3.15,
            20.8,
            y + 3.15
        );

        pdf.line(
            17.85,
            y + 4.25,
            20.8,
            y + 4.25
        );

        pdf.line(
            17.85,
            y + 5.3,
            20.1,
            y + 5.3
        );

    }

    // Judul bagian

    writeText(
        pdf,
        title,
        26,
        y + 5,
        {
            size: 9.4,
            bold: true,
            color: PDF_COLOR.ink
        }
    );
}

/* ============================================================
   7. FOOTER PDF
   ============================================================ */

function drawFooter(pdf, pageNumber) {
    pdfFill(pdf, PDF_COLOR.navy);

    pdf.rect(
        0,
        PDF_SIZE.footerTop,
        210,
        10,
        "F"
    );

    writeText(
        pdf,
        "CampusCare | Dokumen Rahasia",
        12,
        293.4,
        {
            size: 7.8,
            bold: true,
            color: PDF_COLOR.white
        }
    );

    writeText(
        pdf,
        `Halaman ${pageNumber} dari 2`,
        198,
        293.4,
        {
            size: 7.8,
            color: PDF_COLOR.white,
            align: "right"
        }
    );
}


/* ============================================================
   8. TANDA CENTANG PDF
   ============================================================ */

function drawCheck(pdf, x, y, size = 1) {
    pdfStroke(pdf, PDF_COLOR.primary);

    pdf.setLineWidth(0.8 * size);
    pdf.setLineCap("round");
    pdf.setLineJoin("round");

    pdf.line(
        x - 2 * size,
        y,
        x - 0.45 * size,
        y + 1.5 * size
    );

    pdf.line(
        x - 0.45 * size,
        y + 1.5 * size,
        x + 2.4 * size,
        y - 1.5 * size
    );
}


/* ============================================================
   9. HALAMAN 1 - INFORMASI PEMERIKSAAN
   ============================================================ */

function drawIdentityPanel(pdf, data) {
    roundedBox(pdf, 12, 44.5, 186, 30, {
        fill: PDF_COLOR.alternate,
        border: PDF_COLOR.border,
        radius: 2.5
    });

    roundedBox(pdf, 15, 47, 23, 25, {
        fill: PDF_COLOR.soft,
        border: PDF_COLOR.soft,
        noBorder: true
    });

    pdfStroke(pdf, PDF_COLOR.primary);
    pdf.setLineWidth(0.7);

    pdf.roundedRect(22, 52.5, 9, 14, 1, 1, "S");

    pdf.line(24, 57, 29, 57);
    pdf.line(24, 59.8, 29, 59.8);
    pdf.line(24, 62.6, 28, 62.6);

    pdfFill(pdf, PDF_COLOR.primary);
    pdf.roundedRect(
        24.3,
        50.6,
        4.3,
        3.2,
        0.7,
        0.7,
        "F"
    );

    const rows = [
        ["Kode Hasil", data.kode_hasil || `#${data.id}`],
        ["Pengguna", data.nama_pengguna || "-"],
        ["Tanggal Pemeriksaan", data.tanggal || "-"],
        [
            "Jenis Pemeriksaan",
            "Pemeriksaan Kondisi Emosional - 21 Pertanyaan"
        ]
    ];

    rows.forEach(([label, value], i) => {
        const y = 51.5 + i * 5.7;

        writeText(pdf, label, 43, y, {
            size: 8.1,
            bold: true
        });

        writeText(pdf, ":", 97, y, {
            size: 8
        });

        const text = cleanText(value);

        const lines = wrapText(
            pdf,
            text,
            93,
            7.8
        );

        if (lines.length > 1) {
            writeText(pdf, lines[0], 103, y, {
                size: 7.2
            });
        } else {
            writeText(pdf, text, 103, y, {
                size: 7.8
            });
        }
    });
}


/* ============================================================
   10. HALAMAN 1 - RINGKASAN HASIL
   ============================================================ */

function interpretation(item) {
    const name = String(
        item.nama || ""
    ).trim().toLowerCase();

    const category = String(
        item.kategori || ""
    ).trim().toLowerCase();

    return `Skor gejala ${name} berada dalam rentang ${category} berdasarkan hasil pemeriksaan.`;
}

function drawSummaryTable(pdf, data) {
    drawSectionTitle(pdf, "Ringkasan Hasil", 78, "bar");

    const x = 12;
    const y = 87;
    const columns = [32, 31, 32, 91];
    const positions = [12, 44, 75, 107];
    const headerHeight = 8;
    const rowHeight = 11.2;

    pdfFill(pdf, PDF_COLOR.primary);
    pdf.rect(x, y, 186, headerHeight, "F");

    [
        "Aspek",
        "Skor (0-42)",
        "Kategori",
        "Interpretasi Singkat"
    ].forEach((label, i) => {
        writeText(
            pdf,
            label,
            positions[i] + columns[i] / 2,
            y + 5.2,
            {
                size: 7.5,
                bold: true,
                color: PDF_COLOR.white,
                align: "center"
            }
        );
    });

    ASPEK.forEach((name, index) => {
        const item = data.subskala.find(
            entry => entry.nama === name
        );

        const rowY = y + 8 + index * rowHeight;

        pdfFill(
            pdf,
            index % 2 === 0
                ? PDF_COLOR.white
                : PDF_COLOR.alternate
        );

        pdf.rect(
            x,
            rowY,
            186,
            rowHeight,
            "F"
        );

        writeText(pdf, name, 15, rowY + 6.7, {
            size: 8.1,
            bold: true
        });

        writeText(
            pdf,
            String(item.skor),
            59.5,
            rowY + 6.7,
            {
                size: 8.5,
                bold: true,
                align: "center"
            }
        );

        roundedBox(pdf, 79, rowY + 2, 24, 7, {
            fill: categoryColor(item.kategori),
            noBorder: true,
            radius: 2
        });

        writeText(
            pdf,
            item.kategori,
            91,
            rowY + 6.5,
            {
                size: 7.1,
                bold: true,
                align: "center"
            }
        );

        const lines = wrapText(
            pdf,
            interpretation(item),
            85,
            7.1
        );

        if (lines.length > 2) {
            throw new Error(
                "Interpretasi terlalu panjang untuk tabel."
            );
        }

        const startY = lines.length > 1
            ? rowY + 4.5
            : rowY + 6.7;

        lines.forEach((line, i) => {
            writeText(
                pdf,
                line,
                110,
                startY + i * 3.4,
                { size: 7.1 }
            );
        });
    });

    const bottom = y + 8 + 3 * rowHeight;

    const boundaries = [12, 44, 75, 107, 198];

    boundaries.forEach(boundary => {
        drawLine(
            pdf,
            boundary,
            y,
            boundary,
            bottom,
            PDF_COLOR.grid
        );
    });

    [y, y + 8, y + 19.2, y + 30.4, bottom]
        .forEach(boundary => {
            drawLine(
                pdf,
                12,
                boundary,
                198,
                boundary,
                PDF_COLOR.grid
            );
        });
}


/* ============================================================
   11. HALAMAN 1 - GRAFIK SKOR TIAP ASPEK
   ============================================================ */

function drawScoreChart(pdf, data) {
    drawSectionTitle(
        pdf,
        "Grafik Skor Tiap Aspek",
        132,
        "bar"
    );

    const plotX = 39;
    const plotWidth = 91;
    const chartTop = 146;
    const chartBottom = 181;

    for (let score = 0; score <= 42; score += 6) {
        const x = plotX + (score / 42) * plotWidth;

        drawLine(
            pdf,
            x,
            chartTop,
            x,
            chartBottom,
            PDF_COLOR.grid
        );

        writeText(
            pdf,
            String(score),
            x,
            185.3,
            {
                size: 7,
                align: "center"
            }
        );
    }

    const rowY = [150, 160.8, 171.6];

    ASPEK.forEach((name, index) => {
        const item = data.subskala.find(
            entry => entry.nama === name
        );

        const score = Number(item.skor);
        const y = rowY[index];

        writeText(pdf, name, 35, y + 3.4, {
            size: 8.1,
            bold: true,
            align: "right"
        });

        const width = (score / 42) * plotWidth;

        if (width > 0) {
            pdfFill(pdf, aspectColor(name));
            pdf.rect(
                plotX,
                y,
                width,
                5.5,
                "F"
            );
        }

        writeText(
            pdf,
            String(score),
            Math.min(135, plotX + width + 2),
            y + 3.5,
            {
                size: 8,
                bold: true
            }
        );
    });

    writeText(pdf, "Skor", 84.5, 191.2, {
        size: 8,
        bold: true,
        align: "center"
    });

    drawDepressionLegend(pdf);
}


/* ============================================================
   12. HALAMAN 1 - LEGENDA DEPRESI
   ============================================================ */

function drawDepressionLegend(pdf) {
    roundedBox(pdf, 141, 142.5, 57, 49.5, {
        fill: PDF_COLOR.white,
        border: PDF_COLOR.border,
        radius: 2.2
    });

    roundedBox(pdf, 141, 142.5, 57, 7.7, {
        fill: PDF_COLOR.primary,
        noBorder: true,
        radius: 2.2
    });

    writeText(
        pdf,
        "Kategori Skor Depresi",
        169.5,
        147.5,
        {
            size: 7.9,
            bold: true,
            color: PDF_COLOR.white,
            align: "center"
        }
    );

    const categories = [
        ["Normal", "0 - 9", PDF_COLOR.greenBadge],
        ["Ringan", "10 - 13", PDF_COLOR.yellowBadge],
        ["Sedang", "14 - 20", PDF_COLOR.orangeBadge],
        ["Berat", "21 - 27", PDF_COLOR.redBadge],
        ["Sangat Berat", "28 - 42", PDF_COLOR.purpleBadge]
    ];

    categories.forEach(([label, range, color], i) => {
        const y = 155.7 + i * 7.1;

        roundedBox(pdf, 145, y - 3.3, 5, 4.8, {
            fill: color,
            noBorder: true,
            radius: 1
        });

        writeText(pdf, label, 153, y, {
            size: 7.2
        });

        writeText(pdf, range, 194, y, {
            size: 7.2,
            align: "right"
        });
    });
}


/* ============================================================
   13. HALAMAN 1 - KESIMPULAN
   ============================================================ */

function drawConclusion(pdf, data) {
    drawSectionTitle(
        pdf,
        "Kesimpulan Hasil",
        196,
        "document"
    );

    const conclusion =
        data.kesimpulan ||
        "Kesimpulan pemeriksaan tidak tersedia.";

    const lines = wrapText(
        pdf,
        conclusion,
        182,
        7.8
    );

    if (lines.length > 5) {
        throw new Error(
            "Kesimpulan melebihi area halaman pertama."
        );
    }

    writeParagraph(
        pdf,
        conclusion,
        14,
        207,
        182,
        {
            size: 7.8,
            lineHeight: 3.5
        }
    );
}


/* ============================================================
   14. HALAMAN 1 - REKOMENDASI
   ============================================================ */

function drawRecommendations(pdf, data) {
    drawSectionTitle(
        pdf,
        "Rekomendasi Tindak Lanjut",
        229,
        "check"
    );

    const list = Array.isArray(data.rekomendasi)
        ? data.rekomendasi
        : [];

    let y = 239;

    list.forEach(text => {
        const lines = wrapText(pdf, text, 174, 7.5);

        drawCheck(pdf, 17, y - 1.1, 0.55);

        writeParagraph(
            pdf,
            text,
            23,
            y,
            173,
            {
                size: 7.5,
                lineHeight: 3.3
            }
        );

        y += Math.max(
            4.2,
            lines.length * 3.3 + 0.9
        );
    });

    if (y > 258) {
        throw new Error(
            "Rekomendasi melebihi area halaman pertama."
        );
    }
}


/* ============================================================
   15. HALAMAN 1 - CATATAN PENGGUNA
   ============================================================ */

function drawFirstPageNote(pdf) {
    roundedBox(pdf, 12, 260, 186, 23, {
        fill: PDF_COLOR.soft,
        border: PDF_COLOR.border,
        radius: 2.4
    });

    pdfStroke(pdf, PDF_COLOR.primary);
    pdf.setLineWidth(0.55);
    pdf.circle(18.5, 265.5, 2.5, "S");

    writeText(pdf, "i", 18.5, 267, {
        size: 9,
        bold: true,
        color: PDF_COLOR.primary,
        align: "center"
    });

    writeText(
        pdf,
        "Catatan untuk Pengguna",
        25,
        266.8,
        {
            size: 9,
            bold: true
        }
    );

    const note =
        "Hasil pemeriksaan awal menggambarkan kondisi emosional " +
        "berdasarkan jawaban pengguna saat pengisian. Hasil ini " +
        "bukan diagnosis medis maupun psikologis. Apabila keluhan " +
        "menetap atau mengganggu aktivitas, disarankan untuk " +
        "berkonsultasi dengan psikolog atau konselor melalui " +
        "layanan CampusCare.";

    const lines = wrapText(pdf, note, 165, 7.1);

    if (lines.length > 4) {
        throw new Error(
            "Catatan halaman pertama terlalu panjang."
        );
    }

    writeParagraph(
        pdf,
        note,
        25,
        272,
        165,
        {
            size: 7.1,
            lineHeight: 3
        }
    );
}


/* ============================================================
   16. MEMBUAT HALAMAN PERTAMA
   ============================================================ */

function drawFirstPage(pdf, data, logo) {
    drawHeader(pdf, logo);

    drawPageTitle(
        pdf,
        "HASIL PEMERIKSAAN AWAL",
        "Pemeriksaan Kondisi Emosional - 21 Pertanyaan"
    );

    drawIdentityPanel(pdf, data);
    drawSummaryTable(pdf, data);
    drawScoreChart(pdf, data);
    drawConclusion(pdf, data);
    drawRecommendations(pdf, data);
    drawFirstPageNote(pdf);
    drawFooter(pdf, 1);
}



/* ============================================================
   17. HALAMAN 2 - IDENTITAS HORIZONTAL
   ============================================================ */

function drawSecondPageIdentity(pdf, data) {
    roundedBox(pdf, 12, 44, 186, 11, {
        fill: PDF_COLOR.alternate,
        border: PDF_COLOR.border,
        radius: 2
    });

    writeText(pdf, "Kode Hasil", 17, 50.8, {
        size: 7.8,
        bold: true
    });

    writeText(pdf, ":", 40, 50.8, {
        size: 7.8
    });

    writeText(
        pdf,
        data.kode_hasil || `#${data.id}`,
        45,
        50.8,
        { size: 7.8 }
    );

    drawLine(pdf, 76, 46, 76, 53, PDF_COLOR.primary);

    writeText(pdf, "Pengguna", 82, 50.8, {
        size: 7.8,
        bold: true
    });

    writeText(pdf, ":", 104, 50.8, {
        size: 7.8
    });

    const userName = String(
        data.nama_pengguna || "-"
    );

    writeText(
        pdf,
        userName.length > 22
            ? userName.slice(0, 20) + "..."
            : userName,
        109,
        50.8,
        { size: 7.5 }
    );

    drawLine(pdf, 143, 46, 143, 53, PDF_COLOR.primary);

    writeText(pdf, "Tanggal", 148, 50.8, {
        size: 7.4,
        bold: true
    });

    writeText(pdf, ":", 167, 50.8, {
        size: 7.4
    });

    writeText(
        pdf,
        String(data.tanggal || "-").split(",")[0],
        171,
        50.8,
        { size: 6.8 }
    );
}


/* ============================================================
   18. HALAMAN 2 - TABEL 21 JAWABAN
   ============================================================ */

function drawAnswersTable(pdf, data) {
    const x = 12;
    const startY = 61;

    const numberWidth = 12;
    const statementWidth = 126;
    const scoreWidth = 12;
    const tableWidth = 186;

    const statementX = x + numberWidth;
    const scoresX = statementX + statementWidth;

    const headerHeight = 8;

    pdfFill(pdf, PDF_COLOR.primary);

    pdf.rect(
        x,
        startY,
        tableWidth,
        headerHeight,
        "F"
    );

    writeText(pdf, "No.", 18, startY + 5.2, {
        size: 7.5,
        bold: true,
        color: PDF_COLOR.white,
        align: "center"
    });

    writeText(
        pdf,
        "Pernyataan",
        statementX + statementWidth / 2,
        startY + 5.2,
        {
            size: 8,
            bold: true,
            color: PDF_COLOR.white,
            align: "center"
        }
    );

    for (let score = 0; score <= 3; score++) {
        writeText(
            pdf,
            String(score),
            scoresX + score * scoreWidth + scoreWidth / 2,
            startY + 5.2,
            {
                size: 8,
                bold: true,
                color: PDF_COLOR.white,
                align: "center"
            }
        );
    }

    const questions = [...data.pertanyaan].sort(
        (a, b) => Number(a.number) - Number(b.number)
    );

    /*
     * Memilih ukuran font berdasarkan panjang
     * seluruh 21 pertanyaan.
     * Tidak menghapus atau memotong teks.
     */

    const configurations = [
        { size: 7, lineHeight: 3.05, padding: 2.2 },
        { size: 6.7, lineHeight: 2.9, padding: 2.1 },
        { size: 6.4, lineHeight: 2.75, padding: 2 }
    ];

    let rows = null;

    for (const config of configurations) {
        const calculated = questions.map(question => {
            const lines = wrapText(
                pdf,
                question.text,
                statementWidth - 6,
                config.size
            );

            const height = Math.max(
                6.3,
                lines.length * config.lineHeight +
                    config.padding
            );

            return {
                question,
                lines,
                height,
                config
            };
        });

        const totalHeight = calculated.reduce(
            (sum, row) => sum + row.height,
            0
        );

        if (
            startY +
            headerHeight +
            totalHeight <= 224
        ) {
            rows = calculated;
            break;
        }
    }

    if (!rows) {
        throw new Error(
            "Tabel 21 jawaban tidak muat pada halaman kedua."
        );
    }

    let currentY = startY + headerHeight;

    rows.forEach((row, index) => {
        const number = Number(
            row.question.number
        );

        const answer = Number(
            data.jawaban[String(number)]
        );

        pdfFill(
            pdf,
            index % 2 === 0
                ? PDF_COLOR.white
                : PDF_COLOR.alternate
        );

        pdf.rect(
            x,
            currentY,
            tableWidth,
            row.height,
            "F"
        );

        writeText(
            pdf,
            `${number}.`,
            x + numberWidth / 2,
            currentY + row.height / 2 + 1,
            {
                size: 7.2,
                align: "center"
            }
        );

        const textHeight =
            (row.lines.length - 1) *
            row.config.lineHeight;

        const textStartY =
            currentY +
            (row.height - textHeight) / 2 +
            1.1;

        row.lines.forEach((line, lineIndex) => {
            writeText(
                pdf,
                line,
                statementX + 3,
                textStartY +
                    lineIndex * row.config.lineHeight,
                {
                    size: row.config.size,
                    color: PDF_COLOR.text
                }
            );
        });

        const checkX =
            scoresX +
            answer * scoreWidth +
            scoreWidth / 2;

        drawCheck(
            pdf,
            checkX,
            currentY + row.height / 2,
            0.8
        );

        drawLine(
            pdf,
            x,
            currentY + row.height,
            x + tableWidth,
            currentY + row.height,
            PDF_COLOR.grid
        );

        currentY += row.height;
    });

    const verticalLines = [
        x,
        statementX,
        scoresX,
        scoresX + scoreWidth,
        scoresX + scoreWidth * 2,
        scoresX + scoreWidth * 3,
        x + tableWidth
    ];

    verticalLines.forEach(lineX => {
        drawLine(
            pdf,
            lineX,
            startY,
            lineX,
            currentY,
            PDF_COLOR.grid
        );
    });

    drawLine(
        pdf,
        x,
        startY,
        x + tableWidth,
        startY,
        PDF_COLOR.border
    );

    return currentY;
}


/* ============================================================
   19. HALAMAN 2 - KETERANGAN SKALA
   ============================================================ */

function drawAnswerLegend(pdf, y) {
    roundedBox(pdf, 12, y, 73, 45, {
        fill: PDF_COLOR.alternate,
        border: PDF_COLOR.border,
        radius: 2.5
    });

    roundedBox(pdf, 12, y, 73, 9, {
        fill: PDF_COLOR.softHeader,
        noBorder: true,
        radius: 2.5
    });

    writeText(
        pdf,
        "Keterangan Skala Jawaban",
        48.5,
        y + 6,
        {
            size: 8.5,
            bold: true,
            align: "center"
        }
    );

    const scales = [
        ["0", "Tidak pernah"],
        ["1", "Kadang-kadang"],
        ["2", "Cukup sering"],
        ["3", "Sangat sering / hampir selalu"]
    ];

    scales.forEach(([number, label], index) => {
        const lineY = y + 17 + index * 6.4;

        writeText(pdf, number, 20, lineY, {
            size: 8.4,
            bold: true
        });

        writeText(pdf, "=", 29, lineY, {
            size: 8
        });

        writeText(pdf, label, 35, lineY, {
            size: label.length > 25 ? 6.6 : 7.7
        });
    });
}


/* ============================================================
   20. HALAMAN 2 - CATATAN PENGGUNA
   ============================================================ */

function drawSecondPageNote(pdf, y) {
    roundedBox(pdf, 93, y, 105, 45, {
        fill: PDF_COLOR.alternate,
        border: PDF_COLOR.border,
        radius: 2.5
    });

    roundedBox(pdf, 93, y, 105, 9, {
        fill: PDF_COLOR.softHeader,
        noBorder: true,
        radius: 2.5
    });

    writeText(
        pdf,
        "Catatan untuk Pengguna",
        99,
        y + 6,
        {
            size: 8.8,
            bold: true
        }
    );

    writeText(
        pdf,
        "Ke-21 pernyataan mewakili tiga aspek kondisi emosional:",
        98,
        y + 15,
        {
            size: 6.9
        }
    );

    const aspects = [
        ["Depresi", "3, 5, 10, 13, 16, 17, 21"],
        ["Kecemasan", "2, 4, 7, 9, 15, 19, 20"],
        ["Stres", "1, 6, 8, 11, 12, 14, 18"]
    ];

    aspects.forEach(([name, items], index) => {
        const rowY = y + 21 + index * 4.3;

        pdfFill(pdf, PDF_COLOR.primary);
        pdf.circle(100, rowY - 0.9, 0.65, "F");

        writeText(pdf, name, 104, rowY, {
            size: 7.2,
            bold: true
        });

        writeText(pdf, ":", 126, rowY, {
            size: 7.2
        });

        writeText(
            pdf,
            `item ${items}`,
            130,
            rowY,
            {
                size: 6.9
            }
        );
    });

    writeParagraph(
        pdf,
        "Hasil ini merupakan pemeriksaan awal, bukan diagnosis medis atau psikologis.",
        98,
        y + 37,
        95,
        {
            size: 7,
            bold: true,
            lineHeight: 3.1,
            color: PDF_COLOR.ink
        }
    );
}


/* ============================================================
   21. MEMBUAT HALAMAN KEDUA
   ============================================================ */

function drawSecondPage(pdf, data, logo) {
    pdf.addPage();

    drawHeader(pdf, logo);

    drawPageTitle(
        pdf,
        "RINCIAN JAWABAN PEMERIKSAAN",
        "Jawaban pengguna pada setiap pernyataan pemeriksaan"
    );

    drawSecondPageIdentity(pdf, data);

    const tableBottom = drawAnswersTable(pdf, data);

    // Dua card didekatkan ke tabel sesuai referensi.
    // Jarak minimal 8 mm dari akhir tabel.
    const noteY = Math.max(
        204,
        tableBottom + 8
    );

    if (noteY + 45 > 283) {
        throw new Error(
            "Catatan halaman kedua melebihi batas PDF."
        );
    }

    drawAnswerLegend(pdf, noteY);
    drawSecondPageNote(pdf, noteY);
    drawFooter(pdf, 2);
}


/* ============================================================
   22. GENERATOR PDF FINAL
   ============================================================ */

async function generateCampusCarePdf(data) {
    validatePdfData(data);

    const logo = await loadCampusCareLogo();

    const pdf = new jsPDF({
        orientation: "portrait",
        unit: "mm",
        format: "a4",
        compress: true
    });

    drawFirstPage(pdf, data, logo);
    drawSecondPage(pdf, data, logo);

    if (pdf.getNumberOfPages() !== 2) {
        throw new Error(
            "PDF harus terdiri dari tepat dua halaman."
        );
    }

    pdf.setProperties({
        title: "Hasil Pemeriksaan Awal CampusCare",
        subject:
            "Ringkasan Hasil dan Rincian Jawaban Pemeriksaan",
        author: "CampusCare",
        creator: "CampusCare"
    });

    const id = String(data.id)
        .replace(/[^0-9]/g, "");

    const fileName =
        "Hasil-Pemeriksaan-Awal-CampusCare-" +
        (id || "Dokumen") +
        ".pdf";

    pdf.save(fileName);
}


/* ============================================================
   23. TOMBOL UNDUH PDF
   ============================================================ */

function initializePdfDownload() {
    const button = document.getElementById(
        "hasilUnduhButton"
    );

    const buttonText = document.getElementById(
        "hasilUnduhText"
    );

    const errorElement = document.getElementById(
        "hasilUnduhError"
    );

    const dataElement = document.getElementById(
        "hasilPdfData"
    );

    if (
        !button ||
        !buttonText ||
        !errorElement ||
        !dataElement
    ) {
        return;
    }

    let data;

    try {
        data = JSON.parse(dataElement.textContent);
    } catch (error) {
        console.error(
            "Data PDF CampusCare tidak dapat dibaca:",
            error
        );

        errorElement.textContent =
            "Data pemeriksaan tidak dapat dibaca.";

        errorElement.hidden = false;
        button.disabled = true;

        return;
    }

    let downloading = false;

    button.addEventListener("click", async () => {
        if (downloading || button.disabled) {
            return;
        }

        downloading = true;
        button.disabled = true;

        button.setAttribute("aria-busy", "true");

        buttonText.textContent = "Menyiapkan PDF...";

        errorElement.hidden = true;
        errorElement.textContent = "";

        try {
            await generateCampusCarePdf(data);
        } catch (error) {
            console.error(
                "Gagal membuat PDF CampusCare:",
                error
            );

            errorElement.textContent =
                error?.message ||
                "PDF tidak berhasil dibuat. Silakan coba kembali.";

            errorElement.hidden = false;
        } finally {
            downloading = false;
            button.disabled = false;

            button.removeAttribute("aria-busy");

            buttonText.textContent = "Unduh Hasil";
        }
    });
}


/* ============================================================
   24. GRAFIK SUBSKALA HALAMAN WEB
   ============================================================ */

function initializeWebCharts() {
    const items = document.querySelectorAll(
        ".hasil-subscale-item"
    );

    items.forEach(item => {
        const bar = item.querySelector(
            ".hasil-progress-fill"
        );

        if (!bar) {
            return;
        }

        const percentage = Number(
            bar.dataset.percent
        );

        if (!Number.isFinite(percentage)) {
            bar.style.width = "0%";
            return;
        }

        const width = Math.min(
            100,
            Math.max(0, percentage)
        );

        bar.style.width = `${width}%`;
    });
}


/* ============================================================
   25. TOAST SUKSES 3 DETIK
   ============================================================ */

function initializeSuccessToast() {
    const toast = document.getElementById(
        "hasilSuccessToast"
    );

    if (!toast) {
        return;
    }

    window.setTimeout(() => {
        toast.classList.add("is-hiding");

        window.setTimeout(() => {
            if (toast.isConnected) {
                toast.remove();
            }
        }, 300);
    }, 3000);
}


/* ============================================================
   26. INISIALISASI SELURUH FITUR
   ============================================================ */

function initializeCampusCareResults() {
    initializeWebCharts();
    initializeSuccessToast();
    initializePdfDownload();
}

if (document.readyState === "loading") {
    document.addEventListener(
        "DOMContentLoaded",
        initializeCampusCareResults,
        { once: true }
    );
} else {
    initializeCampusCareResults();
}
