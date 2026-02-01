<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Certificat Bancaire - Banque VantexCard</title>
    <link href="https://fonts.googleapis.com/...">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=Montserrat:wght@300;400;600&display=swap" rel="stylesheet">
<style>
*{margin:0;padding:0;box-sizing:border-box}

body{
    font-family: DejaVu Sans, sans-serif;
    background:#fff;
    padding:20px;
    color:#333;
}

.certificate{
    border:6px solid #e6e9f0;
    padding:25px;
    border-radius:16px;
    max-width:820px;
    margin:auto;
}

/* HEADER */
.certificate-header{
    text-align:center;
    margin-bottom:20px;
}

.bank-logo{
    display:flex;
    justify-content:center;
    align-items:center;
    margin-bottom:10px;
}

.logo-icon{
    width:50px;
    height:50px;
    border-radius:50%;
    background:#1a3a8f;
    color:#fff;
    display:flex;
    justify-content:center;
    align-items:center;
    margin-right:10px;
    font-size:20px;
}

.bank-name{
    font-size:26px;
    font-weight:bold;
    color:#1a3a8f;
}

.certificate-title{
    font-size:30px;
    margin-top:5px;
    color:#152a6e;
}

.certificate-subtitle{
    font-size:14px;
    letter-spacing:2px;
    color:#666;
}

/* TEXTE */
.certificate-text{
    font-size:14px;
    line-height:1.6;
    text-align:center;
    margin:15px 0;
}

/* INFOS CLIENT */
.client-info{
    background:#f8f9ff;
    padding:15px;
    border-left:4px solid #2a5bd7;
    margin:15px 0;
}

.info-row{
    display:flex;
    font-size:13px;
    margin-bottom:6px;
}

.info-label{
    font-weight:bold;
    min-width:170px;
    color:#152a6e;
}

/* FOOTER */
.certificate-footer{
    display:flex;
    justify-content:space-between;
    margin-top:20px;
}

.signature{
    text-align:center;
    font-size:12px;
}

.signature-line{
    width:160px;
    border-top:1px solid #000;
    margin:25px auto 5px;
}

/* TAMPON */
.stamp{
    width:100px;
    height:100px;
    border-radius:50%;
    border:2px dashed #c00;
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:11px;
    color:#c00;
    font-weight:bold;
}
</style>

</head>
<body>
    <div class="certificate">
        <div class="decoration decoration-1"><i class="fas fa-shield-alt"></i></div>
        <div class="decoration decoration-2"><i class="fas fa-university"></i></div>
        
        <div class="certificate-header">
            <div class="bank-logo">
                <div class="logo-icon"><i class="fas fa-credit-card"></i></div>
                <h1 class="bank-name">VANTEXCARD</h1>
            </div>
            <h2 class="certificate-title">CERTIFICAT BANCAIRE</h2>
            <p class="certificate-subtitle">DOCUMENT OFFICIEL</p>
        </div>
        
        <div class="certificate-body">
            <div class="certificate-text">
                <p>La <span class="highlight">Banque VantexCard</span>, institution financière agréée et régulée, certifie par la présente que le détenteur de ce document est un client privilégié bénéficiant de nos services bancaires exclusifs.</p>
                <p>Ce certificat atteste que le titulaire a satisfait à tous les critères d'éligibilité et jouit d'une relation bancaire solide et digne de confiance avec notre institution.</p>
            </div>
            
            <div class="client-info">
                <div class="info-row">
                    <div class="info-label">Nom du titulaire :</div>
                    <div class="info-value">{{ $client['nom'] }}</div>
                </div>
                <div class="info-row">
                    <div class="info-label">Numéro de compte / IBAN :</div>
                    <div class="info-value">{{ $client['Iban'] }}</div>
                </div>
                 <div class="info-row">
                    <div class="info-label">SWIFT / BIC :</div>
                    <div class="info-value">{{ $client['Bic'] }}</div>
                </div>
                <div class="info-row">
                    <div class="info-label">Type de compte :</div>
                    <div class="info-value">{{ $client['type'] }}</div>
                </div>
                <div class="info-row">
                    <div class="info-label">Date d'ouverture :</div>
                    <div class="info-value">{{ $client['ouverture'] }}</div>
                </div>
                <div class="info-row">
                    <div class="info-label">Date d'expiration :</div>
                    <div class="info-value">{{ $client['expiration'] }}</div>
                </div>
                <div class="info-row">
                    <div class="info-label">Référence du certificat :</div>
                    <div class="info-value">{{ $client['reference'] }}</div>
                </div>
            </div>
            
            <div class="certificate-text">
                <p>Ce document certifie que le titulaire bénéficie de tous les privilèges associés à son statut, y compris l'accès à nos services bancaires internationaux, des taux préférentiels, et une gestion de patrimoine personnalisée.</p>
            </div>
        </div>
        
      
    </div>
</body>
</html>