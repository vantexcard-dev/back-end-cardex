<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lien de paiement expiré | Paiement sécurisé</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
            color: #333;
        }

        .expired-container {
            background: white;
            border-radius: 24px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.15);
            width: 100%;
            max-width: 500px;
            overflow: hidden;
            padding: 50px 40px;
            text-align: center;
            position: relative;
        }

        .expired-icon {
            width: 120px;
            height: 120px;
            margin: 0 auto 30px;
            background: linear-gradient(135deg, #ff6b6b 0%, #ff8e8e 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 10px 30px rgba(255, 107, 107, 0.3);
        }

        .expired-icon i {
            font-size: 60px;
            color: white;
        }

        h1 {
            font-size: 32px;
            font-weight: 700;
            color: #2d3436;
            margin-bottom: 16px;
            line-height: 1.2;
        }

        .subtitle {
            font-size: 18px;
            color: #636e72;
            margin-bottom: 30px;
            line-height: 1.5;
        }

        .details {
            background: #f8f9fa;
            border-radius: 16px;
            padding: 25px;
            margin: 30px 0;
            text-align: left;
            border-left: 4px solid #ff6b6b;
        }

        .detail-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 12px;
            padding-bottom: 12px;
            border-bottom: 1px solid #e9ecef;
        }

        .detail-item:last-child {
            margin-bottom: 0;
            padding-bottom: 0;
            border-bottom: none;
        }

        .detail-label {
            font-weight: 500;
            color: #495057;
            font-size: 15px;
        }

        .detail-value {
            font-weight: 600;
            color: #2d3436;
            font-size: 15px;
        }

        .actions {
            display: flex;
            gap: 16px;
            margin-top: 35px;
            flex-wrap: wrap;
            justify-content: center;
        }

        .btn {
            padding: 16px 32px;
            border-radius: 12px;
            font-weight: 600;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            border: none;
            min-width: 180px;
        }

        .btn-primary {
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
            color: white;
            box-shadow: 0 8px 20px rgba(79, 70, 229, 0.2);
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 25px rgba(79, 70, 229, 0.3);
        }

        .btn-secondary {
            background: #f1f3f5;
            color: #495057;
            border: 1px solid #dee2e6;
        }

        .btn-secondary:hover {
            background: #e9ecef;
            transform: translateY(-3px);
        }

        .timer-container {
            margin-top: 25px;
            padding-top: 25px;
            border-top: 1px solid #e9ecef;
        }

        .timer-title {
            font-size: 15px;
            color: #636e72;
            margin-bottom: 10px;
        }

        .timer {
            font-size: 28px;
            font-weight: 700;
            color: #ff6b6b;
            font-family: 'Courier New', monospace;
            background: #fff5f5;
            padding: 10px 20px;
            border-radius: 10px;
            display: inline-block;
        }

        .contact-info {
            margin-top: 30px;
            font-size: 14px;
            color: #6c757d;
            line-height: 1.5;
        }

        .contact-link {
            color: #4f46e5;
            text-decoration: none;
            font-weight: 500;
        }

        .contact-link:hover {
            text-decoration: underline;
        }

        .logo {
            margin-bottom: 30px;
        }

        .logo-text {
            font-size: 24px;
            font-weight: 700;
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        @media (max-width: 480px) {
            .expired-container {
                padding: 40px 25px;
                border-radius: 20px;
            }
            
            .expired-icon {
                width: 100px;
                height: 100px;
            }
            
            .expired-icon i {
                font-size: 50px;
            }
            
            h1 {
                font-size: 26px;
            }
            
            .subtitle {
                font-size: 16px;
            }
            
            .btn {
                width: 100%;
                min-width: unset;
            }
            
            .actions {
                flex-direction: column;
            }
            
            .details {
                padding: 20px;
            }
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .expired-container {
            animation: fadeIn 0.6s ease-out;
        }

        .pulse {
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% {
                box-shadow: 0 0 0 0 rgba(255, 107, 107, 0.7);
            }
            70% {
                box-shadow: 0 0 0 15px rgba(255, 107, 107, 0);
            }
            100% {
                box-shadow: 0 0 0 0 rgba(255, 107, 107, 0);
            }
        }
    </style>
</head>
<body>
    <div class="expired-container">
        <div class="logo">
            <span class="logo-text">SecurePay</span>
        </div>
        
        <div class="expired-icon pulse">
            <i class="fas fa-clock"></i>
        </div>
        
        <h1>Lien de paiement expiré</h1>
        
        <p class="subtitle">
            Ce lien de paiement n'est plus valide. Pour des raisons de sécurité, 
            les liens de paiement ne sont disponibles que pendant 24 heures.
        </p>
        
        <div class="details">
            <div class="detail-item">
                <span class="detail-label">Raison :</span>
                <span class="detail-value">Temps écoulé</span>
            </div>
            <div class="detail-item">
                <span class="detail-label">Validité :</span>
                <span class="detail-value">24 heures maximum</span>
            </div>
            <div class="detail-item">
                <span class="detail-label">Statut :</span>
                <span class="detail-value" style="color: #ff6b6b; font-weight: 700;">Expiré</span>
            </div>
        </div>
        
        <div class="timer-container">
            <div class="timer-title">Temps écoulé depuis la création :</div>
            <div class="timer" id="expiredTimer">24:00:00</div>
        </div>
        
        <div class="actions">
            <a href="{{ url('/') }}" class="btn btn-primary">
                <i class="fas fa-home"></i>
                Retour à l'accueil
            </a>
            <a href="javascript:void(0);" onclick="location.reload()" class="btn btn-secondary">
                <i class="fas fa-redo"></i>
                Réessayer
            </a>
            <a href="mailto:support@example.com?subject=Lien de paiement expiré" class="btn btn-secondary">
                <i class="fas fa-envelope"></i>
                Contacter le support
            </a>
        </div>
        
        <div class="contact-info">
            <p>Besoin d'aide ? <a href="mailto:support@example.com" class="contact-link">contactez notre support</a></p>
            <p style="margin-top: 8px; font-size: 13px; color: #adb5bd;">
                <i class="fas fa-lock"></i> Vos paiements sont toujours sécurisés
            </p>
        </div>
    </div>

    <script>
        // Animation pour le timer (simulation)
        function updateTimer() {
            const timerElement = document.getElementById('expiredTimer');
            const now = new Date();
            const hours = String(now.getHours()).padStart(2, '0');
            const minutes = String(now.getMinutes()).padStart(2, '0');
            const seconds = String(now.getSeconds()).padStart(2, '0');
            timerElement.textContent = `${hours}:${minutes}:${seconds}`;
        }
        
        // Mettre à jour le timer toutes les secondes
        setInterval(updateTimer, 1000);
        updateTimer();
        
        // Ajouter un effet de confetti au survol du bouton principal
        document.querySelector('.btn-primary').addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-3px) scale(1.02)';
        });
        
        document.querySelector('.btn-primary').addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0) scale(1)';
        });
        
        // Message console pour le débogage
        console.log('Page de lien expiré chargée - ' + new Date().toLocaleString());
    </script>
</body>
</html>