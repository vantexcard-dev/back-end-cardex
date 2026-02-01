<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Paiement sécurisé | {{ config('app.name') }}</title>
<script src="https://js.stripe.com/v3/"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
    /* ===== RESET & BASE ===== */
    * { margin:0; padding:0; box-sizing:border-box; }
    :root {
        --primary: #6366f1;
        --primary-dark: #4f46e5;
        --primary-light: #818cf8;
        --success: #10b981;
        --danger: #ef4444;
        --warning: #f59e0b;
        --dark: #1f2937;
        --light: #f9fafb;
        --gray: #6b7280;
        --gray-light: #e5e7eb;
        --white: #ffffff;
        --shadow: 0 10px 25px rgba(0,0,0,0.05);
        --shadow-lg: 0 20px 60px rgba(0,0,0,0.1);
        --radius: 16px;
        --radius-sm: 8px;
        --transition: all 0.3s cubic-bezier(0.4,0,0.2,1);
    }
    body {
        font-family:'Inter',sans-serif;
        background:linear-gradient(135deg,#f0f4ff 0%,#e0e7ff 100%);
        min-height:100vh;
        display:flex;
        justify-content:center;
        align-items:center;
        padding:24px;
        color:var(--dark);
        line-height:1.6;
    }

    /* ===== CONTAINER ===== */
    .payment-container {
        background:var(--white);
        border-radius:var(--radius);
        box-shadow:var(--shadow-lg);
        width:100%;
        max-width:480px;
        overflow:hidden;
        position:relative;
        animation:slideUp 0.6s ease-out;
    }

    @keyframes slideUp {
        from { opacity:0; transform:translateY(30px); }
        to { opacity:1; transform:translateY(0); }
    }

    /* ===== HEADER ===== */
    .payment-header {
        background: linear-gradient(135deg,var(--primary) 0%,var(--primary-dark) 100%);
        color:var(--white);
        padding:40px 32px;
        text-align:center;
        position:relative;
        overflow:hidden;
    }

    .payment-header .header-content { position:relative; z-index:1; }

    .security-badge {
        display:inline-flex;
        align-items:center;
        gap:8px;
        background: rgba(255,255,255,0.15);
        padding:8px 16px;
        border-radius:100px;
        font-size:13px;
        font-weight:500;
        margin-bottom:20px;
        backdrop-filter:blur(10px);
    }

    .payment-header h1 { font-size:28px; font-weight:700; margin-bottom:12px; }
    .payment-header .subtitle { opacity:0.9; font-size:15px; margin-bottom:24px; }
    .amount-display { font-size:56px; font-weight:700; margin:16px 0; text-shadow:0 2px 4px rgba(0,0,0,0.1); }
    .amount-currency { font-size:24px; font-weight:500; opacity:0.9; margin-left:4px; }

    /* ===== PROGRESS BAR ===== */
    .progress-bar { height:4px; background:var(--gray-light); border-radius:2px; overflow:hidden; margin:20px 0; }
    .progress-fill { height:100%; background:linear-gradient(90deg,var(--primary),var(--primary-light)); width:0%; transition:width 0.5s ease; border-radius:2px; }

    /* ===== BODY ===== */
    .payment-body { padding:40px 32px; }

    /* ===== FORM ===== */
    .form-group { margin-bottom:28px; }
    .form-label { display:flex; align-items:center; gap:8px; font-weight:600; color:var(--dark); font-size:15px; }
    .form-label i { color: var(--primary); }

    .card-element-container {
    border: 2px solid var(--gray-light);
    border-radius: var(--radius-sm);
    background: var(--white);
    transition: var(--transition);
    min-height: 56px;
    padding: 12px 16px;       /* Ajout de padding pour que le champ ne touche les bords */
    display: flex;             /* Flex pour que l’élément Stripe remplisse le conteneur */
    align-items: center;       /* Centre verticalement */
}

/* Style spécifique à Stripe */
.StripeElement {
    flex: 1 1 auto;            /* Prend tout l’espace disponible */
    height: 32px;              /* Hauteur adaptée à l’intérieur du padding */
    display: block;
}

.StripeElement--focus {
    border-color: var(--primary);
    box-shadow: 0 0 0 4px rgba(99,102,241,0.1);
}

.StripeElement--invalid {
    border-color: var(--danger);
    background: #fef2f2;
}



    .stripe-fallback { display:none; color:var(--gray); font-size:14px; text-align:center; padding:20px; background:var(--light); border-radius:var(--radius-sm); border:1px dashed var(--gray-light); }
    .stripe-fallback.show { display:block; }

    /* ===== PAYMENT DETAILS ===== */
    .payment-details { background:var(--light); border-radius:var(--radius); padding:24px; margin:32px 0; border:1px solid var(--gray-light); }
    .details-grid { display:grid; grid-template-columns:repeat(2,1fr); gap:20px; }
    @media(max-width:480px) { .details-grid { grid-template-columns:1fr; } }
    .detail-item { display:flex; flex-direction:column; gap:6px; }
    .detail-label { font-size:13px; color:var(--gray); font-weight:500; text-transform:uppercase; letter-spacing:0.5px; }
    .detail-value { font-size:18px; font-weight:700; color:var(--dark); }
    .detail-value.fee { color:var(--success); }

    /* ===== BUTTON ===== */
    .submit-btn {
        width:100%; background:linear-gradient(135deg,var(--primary) 0%,var(--primary-dark) 100%);
        color:var(--white); border:none; border-radius:var(--radius-sm); padding:20px; font-size:17px; font-weight:600;
        cursor:pointer; transition:var(--transition); display:flex; align-items:center; justify-content:center; gap:12px;
        position:relative; overflow:hidden; margin-top:32px; box-shadow:0 8px 20px rgba(99,102,241,0.2);
    }
    .submit-btn:hover:not(:disabled) { transform:translateY(-3px); box-shadow:0 12px 30px rgba(99,102,241,0.3); }
    .submit-btn:disabled { opacity:0.6; cursor:not-allowed; transform:none; }
    .submit-btn.loading { color:transparent; }
    .submit-btn.loading::after {
        content:''; position:absolute; width:22px; height:22px; border:3px solid rgba(255,255,255,0.3);
        border-top-color:var(--white); border-radius:50%; animation:spin 1s linear infinite;
    }
    @keyframes spin { to { transform:rotate(360deg); } }

    /* ===== ERROR MESSAGE ===== */
    .error-message { color:var(--danger); font-size:14px; margin-top:16px; text-align:center; display:none; background:#fef2f2; padding:16px; border-radius:var(--radius-sm); border-left:4px solid var(--danger); align-items:flex-start; gap:12px; animation:shake 0.5s ease-in-out; }
    .error-message.show { display:flex; }
    .error-message i { font-size:18px; margin-top:1px; }
    @keyframes shake { 0%,100%{transform:translateX(0);} 25%{transform:translateX(-5px);} 75%{transform:translateX(5px);} }

    /* ===== SUCCESS MESSAGE ===== */
    .success-message { text-align:center; padding:48px 32px; display:none; animation:fadeIn 0.8s ease-out; }
    @keyframes fadeIn { from{opacity:0; transform:scale(0.95);} to{opacity:1; transform:scale(1);} }
    .success-icon { width:100px; height:100px; background:linear-gradient(135deg,#10b981 0%,#34d399 100%); border-radius:50%; display:flex; align-items:center; justify-content:center; margin:0 auto 28px; box-shadow:0 10px 30px rgba(16,185,129,0.3); position:relative; animation:successPulse 2s infinite; }
    @keyframes successPulse { 0%{box-shadow:0 0 0 0 rgba(16,185,129,0.4);} 70%{box-shadow:0 0 0 20px rgba(16,185,129,0);} 100%{box-shadow:0 0 0 0 rgba(16,185,129,0);} }
    .success-icon i { font-size:48px; color:var(--white); }
    .success-message h2 { font-size:28px; font-weight:700; color:var(--dark); margin-bottom:16px; }
    .success-message p { color:var(--gray); margin-bottom:12px; font-size:16px; line-height:1.6; }
    .transaction-id { display:inline-block; background:var(--light); padding:12px 20px; border-radius:var(--radius-sm); font-family:'Courier New', monospace; font-size:14px; color:var(--dark); margin:20px 0; border:1px solid var(--gray-light); }

    /* ===== FOOTER ===== */
    .payment-footer { padding:24px 32px; background:var(--light); border-top:1px solid var(--gray-light); display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:16px; }
    .powered-by { display:flex; align-items:center; gap:10px; font-size:14px; color:var(--gray); }
    .powered-by img { height:24px; filter:grayscale(1); transition:var(--transition); }
    .powered-by:hover img { filter:grayscale(0); }
</style>
</head>
<body>
<div class="payment-container">
    <!-- HEADER -->
    <div class="payment-header">
        <div class="header-content">
            <div class="security-badge"><i class="fas fa-lock"></i> Paiement 100% sécurisé</div>
            <h1>Finalisez votre paiement</h1>
            <p class="subtitle">Remplissez vos informations de paiement ci-dessous</p>
            <div class="amount-display">{{ number_format($amount,2) }}<span class="amount-currency">{{ strtoupper($currency) }}</span></div>
            <p class="description">{{ $description ?? 'Recharge de portefeuille sécurisée' }}</p>
        </div>
    </div>

    <!-- PROGRESS -->
    <div class="progress-bar"><div class="progress-fill" id="progressFill"></div></div>

    <!-- BODY -->
    <div class="payment-body">
        <form id="payment-form">
            <div class="form-group">
                <label class="form-label" for="card-element"><i class="fas fa-credit-card"></i> Carte de paiement <span class="tooltip" data-tooltip="Votre carte est traitée de manière sécurisée par Stripe">?</span></label>
                <div class="card-element-container" id="card-element"></div>
                <div class="stripe-fallback" id="stripe-fallback"><i class="fas fa-info-circle"></i> Le champ de carte se charge... Si rien n'apparaît, vérifiez votre connexion.</div>
            </div>

            <div class="payment-details">
                <div class="details-grid">
                    <div class="detail-item"><span class="detail-label">Montant total</span><span class="detail-value">{{ number_format($amount,2) }} {{ strtoupper($currency) }}</span></div>
                    <div class="detail-item"><span class="detail-label">Frais de transaction</span><span class="detail-value fee">0.00 {{ strtoupper($currency) }}</span></div>
                    <div class="detail-item"><span class="detail-label">Disponibilité</span><span class="detail-value">72 heures</span></div>
                    <div class="detail-item"><span class="detail-label">Méthode</span><span class="detail-value">Carte bancaire</span></div>
                </div>
            </div>

            <button type="submit" class="submit-btn" id="submit-button"><i class="fas fa-lock"></i> Payer {{ number_format($amount,2) }} {{ strtoupper($currency) }}</button>
            <div class="error-message" id="card-errors"><i class="fas fa-exclamation-circle"></i> <span id="error-text"></span></div>
            <p style="text-align:center; margin-top:20px; font-size:13px; color:var(--gray);"><i class="fas fa-shield-alt"></i> Vos données sont chiffrées et protégées</p>
        </form>

        <div id="success-message" class="success-message">
            <div class="success-icon"><i class="fas fa-check"></i></div>
            <h2>Paiement réussi !</h2>
            <p>Votre transaction a été traitée avec succès.</p>
            <p>Les fonds seront disponibles dans votre portefeuille sous <strong>72 heures</strong>.</p>
            <div class="transaction-id" id="transaction-id"></div>
            <button onclick="window.location.href='{{ url('/dashboard') }}'" class="submit-btn" style="max-width:280px;margin:20px auto 0;"><i class="fas fa-tachometer-alt"></i> Tableau de bord</button>
        </div>
    </div>

    <!-- FOOTER -->
    <div class="payment-footer">
        <div class="timer"><i class="fas fa-clock"></i> Lien valide 24h • <span id="expiry-timer">23:59:59</span></div>
        <div class="powered-by">Sécurisé par <img src="https://b.stripecdn.com/docs-statics-srv/assets/e0e0b8456076b3b4e3bf21236c20c3c4.svg" alt="Stripe"></div>
    </div>

    <!-- LOADER -->
    <div class="loader-overlay" id="loader"><div class="loader"></div><div class="loader-text">Traitement en cours...</div></div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function(){
    // ===== STRIPE INITIALIZATION =====
    let stripe, elements, card;
    stripe = Stripe('{{ config("services.stripe.key") }}');
    elements = stripe.elements();
    card = elements.create('card',{hidePostalCode:true,style:{base:{color:'#1f2937',fontFamily:'"Inter",sans-serif',fontSize:'16px','::placeholder':{color:'#9ca3af'}}}});
    card.mount('#card-element');

    // ===== REAL-TIME VALIDATION =====
    card.on('change', function(event){
        const container = document.querySelector('.card-element-container');
        const cardErrors = document.getElementById('card-errors');
        const errorText = document.getElementById('error-text');

        if(event.error){ errorText.textContent=event.error.message; cardErrors.classList.add('show'); container.classList.add('StripeElement--invalid'); }
        else{ cardErrors.classList.remove('show'); container.classList.remove('StripeElement--invalid'); }
    });

    // ===== FORM SUBMISSION =====
    const form = document.getElementById('payment-form');
    form.addEventListener('submit', async function(e){
        e.preventDefault();
        const submitButton = document.getElementById('submit-button');
        const loader = document.getElementById('loader');
        const progressFill = document.getElementById('progressFill');
        submitButton.disabled = true; submitButton.classList.add('loading'); loader.classList.add('show'); progressFill.style.width='25%';

        try {
            progressFill.style.width='50%';
            const res = await fetch('/api/payments/create-intent',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':'{{ csrf_token() }}','Accept':'application/json'},body:JSON.stringify({amount:{{ $amount*100 }},currency:'{{ $currency }}',payment_link_id:'{{ $paymentLinkId }}',token:'{{ $token }}'})});
            const intent = await res.json();
            if(!res.ok || !intent.client_secret) throw new Error(intent.error || 'Erreur création PaymentIntent');

            progressFill.style.width='75%';
            const {error,paymentIntent} = await stripe.confirmCardPayment(intent.client_secret,{payment_method:{card:card,billing_details:{email:'{{ Auth::user()->email ?? "" }}',name:'{{ Auth::user()->name ?? "" }}'}}});
            if(error) throw new Error(error.message);

            progressFill.style.width='90%';
            await fetch('/api/payments/record-success',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':'{{ csrf_token() }}'},body:JSON.stringify({payment_intent_id:paymentIntent.id,payment_link_id:'{{ $paymentLinkId }}',token:'{{ $token }}'})});

            progressFill.style.width='100%';
            setTimeout(()=>{document.getElementById('loader').classList.remove('show'); form.style.display='none'; document.getElementById('success-message').style.display='block'; document.getElementById('transaction-id').textContent='Référence : '+paymentIntent.id;},500);
        } catch(err){
            document.getElementById('loader').classList.remove('show'); submitButton.disabled=false; submitButton.classList.remove('loading');
            const cardErrors=document.getElementById('card-errors'); const errorText=document.getElementById('error-text');
            errorText.textContent=err.message; cardErrors.classList.add('show'); progressFill.style.width='0';
        }
    });
});
</script>
</body>
</html>
