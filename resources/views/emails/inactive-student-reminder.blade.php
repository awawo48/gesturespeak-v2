<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <title>Peringatan Mesra Sign Cilik</title>
</head>
<body style="margin:0; padding:24px; background:#f7f4ee; font-family: 'Nunito', Arial, sans-serif; color:#132f4c;">
    <div style="max-width:560px; margin:0 auto; background:#fffdf7; border:2px solid #132f4c; border-radius:16px; overflow:hidden;">
        <div style="background:#132f4c; color:#ffffff; padding:20px 24px;">
            <div style="font-size:12px; letter-spacing:0.06em; color:#7dd3fc; font-weight:700;">SIGN CILIK · BAHASA ISYARAT MALAYSIA</div>
            <h1 style="margin:6px 0 0; font-size:20px; color:#ffe14d;">Peringatan Mesra Latihan BIM</h1>
        </div>

        <div style="padding:24px;">
            <p style="margin:0 0 12px; font-size:15px;">Assalamualaikum &amp; salam sejahtera <strong>{{ $recipientName }}</strong>,</p>

            @if($inactiveDays !== null)
                <p style="margin:0 0 14px; font-size:15px; line-height:1.6; color:#334155;">
                    Kiko merindui <strong>{{ $student->name }}</strong>! Rekod kami menunjukkan
                    <strong>{{ $student->name }}</strong> sudah <strong>{{ $inactiveDays }} hari</strong> tidak berlatih isyarat BIM.
                </p>
            @else
                <p style="margin:0 0 14px; font-size:15px; line-height:1.6; color:#334155;">
                    Jom bantu <strong>{{ $student->name }}</strong> mulakan latihan pertama Bahasa Isyarat Malaysia hari ini bersama Kiko.
                </p>
            @endif

            <div style="background:#f8fafc; border:1.5px solid #cbd5e1; border-radius:12px; padding:14px 16px; margin-bottom:20px;">
                <div style="font-size:12px; color:#64748b; font-weight:700;">KOD MURID</div>
                <div style="font-size:18px; font-weight:900; color:#132f4c; letter-spacing:1px;">{{ $student->student_code }}</div>
                <div style="font-size:13px; color:#475569; margin-top:4px;">Bintang terkumpul: <strong>{{ $student->stars }} Bintang</strong></div>
            </div>

            <p style="margin:0 0 20px; font-size:14px; color:#475569; line-height:1.6;">
                Hanya 5 minit sehari sudah mencukupi untuk mengukuhkan ingatan isyarat dan mengumpul bintang baharu melalui modul latihan atau permainan <em>Penembak Buih Bintang</em>.
            </p>

            <div style="text-align:center; margin:24px 0;">
                <a href="{{ url('/login') }}" style="display:inline-block; background:#ffe14d; color:#132f4c; text-decoration:none; font-weight:800; font-size:15px; padding:12px 24px; border-radius:10px; border:2px solid #132f4c;">
                    Mula Latihan Sekarang
                </a>
            </div>

            @if($senderName)
                <p style="margin:18px 0 0; font-size:13px; color:#64748b;">
                    Dihantar oleh: <strong>{{ $senderName }}</strong> melalui Portal Sign Cilik.
                </p>
            @endif
        </div>

        <div style="background:#f8fafc; border-top:1px solid #e2e8f0; padding:14px 24px; font-size:12px; color:#64748b; text-align:center;">
            Sign Cilik · Pembelajaran Bahasa Isyarat Malaysia (BIM) · Privasi kanak-kanak terjaga (PDPA)
        </div>
    </div>
</body>
</html>
