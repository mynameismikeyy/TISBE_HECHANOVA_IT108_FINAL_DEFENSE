<?php
require_once __DIR__.'/../app/bootstrap.php';
$uuid = trim($_GET['uuid'] ?? '');
$cert = null;
if ($uuid !== '') {
    $stmt = $pdo->prepare('SELECT c.certificate_uuid, c.qr_payload, c.status, c.completion_date, t.title AS training_title, u.first_name, u.last_name FROM certificates c JOIN trainings t ON c.training_id = t.id JOIN users u ON c.farmer_user_id = u.id WHERE c.certificate_uuid = ?');
    $stmt->execute([$uuid]);
    $cert = $stmt->fetch();
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Certificate of Completion</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
<link href="/Farmer_Training_Certification_Registry/assets/css/app.css" rel="stylesheet">
<style>
html, body {
    margin: 0;
    padding: 0;
    width: 100%;
    height: 100%;
    overflow-x: hidden;
}
body { 
    background-color: #f8f9fa;
    padding: 20px 20px 0;
    box-sizing: border-box;
}
.navbar {
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}
.certificate-container { 
    width: 297mm;  /* A4 width in landscape */
    height: 210mm; /* A4 height in landscape */
    margin: 20px auto;
    position: relative;
    background: white;
    box-shadow: 0 0 10px rgba(0,0,0,0.1);
    top: 20px;
}
.certificate {
    background: #fff;
    border: 20px solid #1a4d2e;
    padding: 30px 50px;
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    box-shadow: 0 0 30px rgba(0,0,0,0.1);
    background-image: url('data:image/svg+xml;utf8,<svg width="100" height="100" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg"><path d="M10,10 L90,10 L90,90 L10,90 Z" fill="none" stroke="%23e8f5e9" stroke-width="1"/></svg>');
    background-size: 100px 100px;
    display: flex;
    flex-direction: column;
    overflow: hidden;
    box-sizing: border-box;
    width: 100%;
    height: 100%;
.certificate-border {
    position: absolute;
    top: 20px;
    left: 20px;
    right: 20px;
    bottom: 20px;
    border: 2px solid #4a7c59;
    pointer-events: none;
}
.certificate-header {
    text-align: center;
    margin: 1% 0 2%;
    position: relative;
    padding-bottom: 1%;
}
.certificate-header:after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 20%;
    right: 20%;
    height: 2px;
    background: linear-gradient(90deg, transparent, #4a7c59, transparent);
}
.certificate-title {
    font-family: 'Playfair Display', serif;
    font-size: 48px;
    font-weight: 700;
    color: #1a4d2e;
    margin: 0 0 15px;
    letter-spacing: 3px;
    text-transform: uppercase;
}
.certificate-subtitle {
    font-family: 'Poppins', sans-serif;
    font-size: 18px;
    color: #4a7c59;
    letter-spacing: 5px;
    text-transform: uppercase;
}
.certificate-body {
    text-align: center;
    padding: 1% 0;
    margin: 1% 0;
    font-family: 'Poppins', sans-serif;
    position: relative;
    flex-grow: 1;
    display: flex;
    flex-direction: column;
    justify-content: space-around;
}
.recipient-name {
    font-family: 'Playfair Display', serif;
    font-size: 2.8vw;
    color: #1a4d2e;
    margin: 2% 10%;
    padding: 2% 0;
    border-top: 1px solid #e0e0e0;
    border-bottom: 1px solid #e0e0e0;
    display: inline-block;
    font-weight: 700;
    line-height: 1.2;
    min-height: 1.5em;
}
.certificate-text {
    font-size: 1.2vw;
    line-height: 1.6;
    color: #555;
    max-width: 90%;
    margin: 0 auto 2%;
}
.certificate-footer {
    display: flex;
    justify-content: space-between;
    margin: 2% 0 0;
    padding: 2% 0 0;
    border-top: 1px solid #e0e0e0;
    min-height: 20%;
}
.signature {
    text-align: center;
    margin-top: 20px;
    flex: 1;
    position: relative;
}
.signature-line {
    border-top: 1px solid #333;
    width: 220px;
    margin: 0 auto 10px;
    height: 1px;
}
.signature-name {
    font-weight: 600;
    margin-top: 5px;
    font-size: 18px;
    color: #1a4d2e;
}
.signature-title {
    font-size: 14px;
    color: #666;
}
.qr-container {
    text-align: center;
    margin-top: 30px;
    padding-top: 20px;
}
.qr {
    width: 100px;
    height: 100px;
    margin: 0 auto;
    padding: 10px;
    background: white;
    border: 1px solid #e0e0e0;
}
.watermark {
    position: absolute;
    opacity: 0.03;
    font-size: 240px;
    font-weight: bold;
    color: #1a4d2e;
    left: 50%;
    top: 50%;
    transform: translate(-50%, -50%) rotate(-30deg);
    white-space: nowrap;
    pointer-events: none;
    z-index: 0;
    font-family: 'Playfair Display', serif;
}
.seal {
    position: absolute;
    right: 60px;
    top: 50px;
    width: 120px;
    opacity: 0.8;
}
.certificate-details {
    display: flex;
    justify-content: space-between;
    margin-top: 30px;
    padding: 15px 0;
    border-top: 1px solid #e0e0e0;
    border-bottom: 1px solid #e0e0e0;
    font-size: 16px;
    color: #555;
}
.certificate-number {
    text-align: left;
}
.certificate-date {
    text-align: right;
}
.certificate-seal {
    position: absolute;
    right: 5%;
    top: 50%;
    transform: translateY(-50%);
    width: 12%;
    aspect-ratio: 1/1;
    border: 2px solid #4a7c59;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    background: rgba(255,255,255,0.9);
    min-width: 120px;
    min-height: 120px;
}
.certificate-seal-inner {
    border: 1px solid #4a7c59;
    border-radius: 50%;
    width: 85%;
    height: 85%;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-direction: column;
    padding: 5%;
    text-align: center;
}
.certificate-seal-text {
    font-family: 'Playfair Display', serif;
    font-size: 0.8vw;
    color: #1a4d2e;
    line-height: 1.3;
    text-transform: uppercase;
}
.certificate-seal-icon {
    font-size: 2vw;
    color: #1a4d2e;
    margin-bottom: 5%;
}
@media print {
    /* Hide navigation and print button in print view */
    .d-print-none,
    .navbar,
    .no-print,
    .no-print * {
        display: none !important;
    }
    
    @page {
        size: 297mm 210mm; /* A4 landscape */
        margin: 0;
    }
    html, body {
        width: 297mm;
        height: 210mm;
        margin: 0;
        padding: 0;
    }
    body { 
        padding: 0;
        background: white;
        margin: 0;
    }
    .no-print { 
        display: none !important;
    }
    .certificate { 
        border: 20px solid #1a4d2e !important;
        box-shadow: none !important;
        width: 100% !important;
        height: 100% !important;
        position: absolute !important;
        top: 0 !important;
        left: 0 !important;
        margin: 0 !important;
        padding: 3% 5% !important;
    }
        .certificate-container {
        width: 297mm !important;
        height: 210mm !important;
        max-width: none !important;
        padding: 0 !important;
        margin: 0 auto !important;
    }
    .certificate-text {
        font-size: 16px !important;
    }
    .recipient-name {
        font-size: 32px !important;
    }
    .certificate-seal-text {
        font-size: 10px !important;
    }
    .certificate-seal-icon {
        font-size: 24px !important;
    }
}
</style>
</head>
<body style="padding-top: 56px;">
<!-- Navigation bar -->
<nav class="navbar navbar-expand-lg navbar-dark bg-success d-print-none fixed-top" style="min-height: 56px;">
    <div class="container-fluid px-4">
        <a class="navbar-brand fw-bold" href="dashboard.php" style="font-size: 1.25rem;">
            <i class="fas fa-leaf me-2"></i>Farmer Training Registry
        </a>
        <div class="d-flex">
            <button class="btn btn-light" onclick="window.print()">
                <i class="fas fa-print me-2"></i>Print Certificate
            </button>
        </div>
    </div>
</nav>

<div class="container-fluid">
    <?php if ($cert): 
        $completionDate = new DateTime($cert['completion_date']);
        $formattedDate = $completionDate->format('F j, Y');
    ?>
    <div class="certificate-container">
        <div class="certificate">
            <div class="certificate-border"></div>
            <div class="watermark">CERTIFICATE OF ACHIEVEMENT</div>
            
            <div class="certificate-header">
                <div class="certificate-subtitle">This is to certify that</div>
                <div class="certificate-title">Certificate of Completion</div>
            </div>
            
            <div class="certificate-body">
                <div class="certificate-text">
                    <p>is hereby awarded to</p>
                    <div class="recipient-name">
                        <?php echo htmlspecialchars($cert['first_name'].' '.$cert['last_name']); ?>
                    </div>
                    <p>for successfully completing the training program</p>
                    <div class="fw-bold my-3" style="color: #1a4d2e; font-size: 1.4em; letter-spacing: 1px;">
                        "<?php echo htmlspecialchars($cert['training_title']); ?>"
                    </div>
                    <p>with dedication and commitment to agricultural excellence.</p>
                </div>
                
                <div class="certificate-details">
                    <div class="certificate-number">
                        <strong>Certificate ID:</strong> <?php echo htmlspecialchars($cert['certificate_uuid']); ?>
                    </div>
                    <div class="certificate-date">
                        <strong>Date of Completion:</strong> <?php echo $formattedDate; ?>
                    </div>
                </div>
                
                <div class="certificate-footer">
                    <div class="signature">
                        <div class="signature-line"></div>
                        <div class="signature-name">Training Coordinator</div>
                        <div class="signature-title">Farmer Training Program</div>
                    </div>
                    
                    <div class="signature">
                        <div class="certificate-seal">
                            <div class="certificate-seal-inner">
                                <div class="certificate-seal-icon">
                                    <i class="fas fa-certificate"></i>
                                </div>
                                <div class="certificate-seal-text">
                                    Official Seal<br>Farmer Training Registry
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="signature">
                        <div class="signature-line"></div>
                        <div class="signature-name">Program Director</div>
                        <div class="signature-title">Farmer Training Registry</div>
                    </div>
                </div>
                
                <div class="qr-container">
                    <div>Verify this certificate online:</div>
                    <div class="my-2">
                        <small>https://yourdomain.com/verify?code=<?php echo htmlspecialchars($cert['certificate_uuid']); ?></small>
                    </div>
                    <canvas id="qr" class="qr"></canvas>
                </div>
            </div>
            
            <div class="text-center mt-3">
                <small class="text-muted">
                    This certificate is issued by Farmer Training Registry and can be verified online.
                    Not valid without the official seal and signature.
                </small>
            </div>
        </div>
    </div>
    <?php else: ?>
    <div class="alert alert-danger mt-4">Certificate not found or invalid certificate ID</div>
    <?php endif; ?>
</div>
<script src="https://cdn.jsdelivr.net/npm/qrcode@1.5.3/build/qrcode.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const payload = <?php echo json_encode($cert ? $cert['qr_payload'] : ''); ?>;
    if (payload) {
        const canvas = document.getElementById('qr');
        QRCode.toCanvas(canvas, payload, {
            width: 120,
            margin: 1,
            color: {
                dark: '#1a4d2e',
                light: '#ffffff'
            }
        }, function(error) {
            if (error) console.error('QR Code generation error:', error);
        });
    }
    
    // Add border animation on load
    const certBorder = document.querySelector('.certificate');
    if (certBorder) {
        certBorder.style.animation = 'borderFadeIn 1.5s ease-out';
    }
});
</script>
<style>
@keyframes borderFadeIn {
    from { 
        transform: scale(0.98);
        opacity: 0.8;
        box-shadow: 0 0 0 rgba(26, 77, 46, 0);
    }
    to {
        transform: scale(1);
        opacity: 1;
        box-shadow: 0 0 30px rgba(0,0,0,0.1);
    }
}
</style>
</body>
</html>
