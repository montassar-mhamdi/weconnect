<?php
require(__DIR__ . '/../../config.php');

// Vérifier si Stripe est installé
$stripe_installed = file_exists(__DIR__ . '/../../vendor/autoload.php');
if ($stripe_installed) {
    require_once(__DIR__ . '/../../vendor/autoload.php');
   \Stripe\Stripe::setApiKey('YOUR_STRIPE_TEST_KEY');
}

// Récupérer l'ID de l'article
$id_blog = isset($_GET['id_blog']) ? (int)$_GET['id_blog'] : 0;

// Charger l'article
$article = null;
if ($id_blog > 0) {
    $stmt = $pdo->prepare("SELECT id_blog, titre_blog FROM blogs WHERE id_blog = ? AND est_publie_blog = 1");
    $stmt->execute([$id_blog]);
    $article = $stmt->fetch(PDO::FETCH_ASSOC);
}

$erreurs = [];
$success = false;

// ============================================================================
// TRAITEMENT DU FORMULAIRE DE DONATION
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    $id_blog = !empty($_POST['id_blog']) ? (int)$_POST['id_blog'] : null;
    $montant = isset($_POST['montant']) ? floatval($_POST['montant']) : 0;
    $nom = trim($_POST['nom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $tel = trim($_POST['tel'] ?? '');
    $payment_method = trim($_POST['payment_method'] ?? '');
    $payment_id = trim($_POST['payment_id'] ?? '');
    
    // Validation
    if ($montant <= 0) {
        $erreurs[] = "Merci de saisir un montant supérieur à 0.";
    }
    if (empty($nom)) {
        $erreurs[] = "Le nom est requis.";
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreurs[] = "Email invalide.";
    }
    
    // Traitement Stripe
    if (empty($erreurs) && $payment_method === 'stripe' && !empty($payment_id)) {
        if (!$stripe_installed) {
            $erreurs[] = "Stripe n'est pas installé. Utilisez PayPal ou installez Stripe avec Composer.";
        } else {
            try {
                // Créer un PaymentIntent avec Stripe
                $paymentIntent = \Stripe\PaymentIntent::create([
                    'amount' => intval($montant * 100),
                    'currency' => 'eur',
                    'payment_method' => $payment_id,
                    'confirm' => true,
                    'description' => "Don pour " . ($article ? $article['titre_blog'] : 'WeConnect'),
                    'receipt_email' => $email,
                    'metadata' => [
                        'donor_name' => $nom,
                        'blog_id' => $id_blog
                    ],
                    'automatic_payment_methods' => [
                        'enabled' => true,
                        'allow_redirects' => 'never'
                    ]
                ]);
                
                if ($paymentIntent->status === 'succeeded') {
                    $etat = 'valide';
                    $payment_id = $paymentIntent->id;
                } else {
                    $erreurs[] = "Le paiement n'a pas été confirmé. Statut: " . $paymentIntent->status;
                }
                
            } catch (\Stripe\Exception\CardException $e) {
                $erreurs[] = "Erreur de carte: " . $e->getError()->message;
            } catch (\Stripe\Exception\ApiErrorException $e) {
                $erreurs[] = "Erreur Stripe: " . $e->getMessage();
            } catch (Exception $e) {
                $erreurs[] = "Erreur de paiement: " . $e->getMessage();
            }
        }
    }
    
    // Traitement PayPal - MODIFIÉ POUR TEST
if (empty($erreurs) && $payment_method === 'paypal') {
    $etat = 'valide';
    // Crée un ID de paiement factice pour le test
    if (empty($payment_id)) {
        $payment_id = 'PAYPAL-TEST-' . time();
    }
}
    
    // Enregistrer le don
    if (empty($erreurs)) {
        try {
            // Vérifier si les colonnes existent
            $check_columns = $pdo->query("SHOW COLUMNS FROM dons LIKE 'payment_method'")->rowCount();
            
            if ($check_columns > 0) {
                // Nouvelle structure avec payment_method
                $stmt = $pdo->prepare("
                    INSERT INTO dons (id_blog, montant_don, donnateur_don, email_don, tel_don, date_don, etat_don, payment_method, payment_id)
                    VALUES (:id_blog, :montant, :nom, :email, :tel, NOW(), :etat, :payment_method, :payment_id)
                ");
                
                $stmt->execute([
                    ':id_blog' => $id_blog,
                    ':montant' => $montant,
                    ':nom' => $nom,
                    ':email' => $email,
                    ':tel' => $tel,
                    ':etat' => $etat ?? 'valide',
                    ':payment_method' => $payment_method,
                    ':payment_id' => $payment_id
                ]);
            } else {
                // Ancienne structure sans payment_method
                $stmt = $pdo->prepare("
                    INSERT INTO dons (id_blog, montant_don, donnateur_don, email_don, tel_don, date_don, etat_don)
                    VALUES (:id_blog, :montant, :nom, :email, :tel, NOW(), :etat)
                ");
                
                $stmt->execute([
                    ':id_blog' => $id_blog,
                    ':montant' => $montant,
                    ':nom' => $nom,
                    ':email' => $email,
                    ':tel' => $tel,
                    ':etat' => $etat ?? 'valide'
                ]);
            }
            
            $success = true;
            
        } catch (PDOException $e) {
            $erreurs[] = "Erreur d'enregistrement: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Faire un don - WeConnect</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- SDK PayPal -->
   <script src="https://www.paypal.com/sdk/js?client-id=sb&currency=EUR"></script>
    <?php if ($stripe_installed): ?>
    <!-- Stripe.js -->
    <script src="https://js.stripe.com/v3/"></script>
    <?php endif; ?>
    
    <style>
        :root {
            --primary-color: #93C572;
            --primary-dark: #7bb85d;
            --secondary-color: #f4f7fb;
            --text-dark: #3a3a3a;
            --text-light: #6c757d;
            --success-color: #28a745;
            --danger-color: #dc3545;
            --border-color: #e9ecef;
            --shadow: 0 8px 24px rgba(0, 0, 0, 0.08);
            --radius-sm: 8px;
            --radius-md: 20px;
            --radius-lg: 30px;
        }
        
        body {
            background: var(--secondary-color);
            font-family: "Segoe UI", sans-serif;
            margin: 0;
            padding: 0;
        }

        .donate-hero {
            background: linear-gradient(120deg, var(--primary-color), #a7d88a);
            color: white;
            padding: 60px 0;
            text-align: center;
            margin-bottom: 40px;
        }

        .donate-hero h1 {
            font-weight: 700;
            font-size: 38px;
            margin-bottom: 15px;
        }

        .donate-section {
            max-width: 1100px;
            margin: 0 auto;
            padding: 0 15px;
        }

        .donate-card {
            background: #fff;
            border-radius: var(--radius-md);
            padding: 35px;
            box-shadow: var(--shadow);
            margin-bottom: 30px;
            height: 100%;
        }

        .donate-title {
            font-size: 24px;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 20px;
        }

        .donate-amount-buttons {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }

        .donate-amount-buttons button {
            border-radius: 25px;
            padding: 8px 20px;
            font-size: 15px;
            border: 2px solid var(--primary-color);
            color: var(--primary-color);
            background: white;
            transition: all 0.3s ease;
            cursor: pointer;
            font-weight: 500;
        }

        .donate-amount-buttons button:hover,
        .donate-amount-buttons button.active {
            background: var(--primary-color);
            color: white;
            transform: translateY(-2px);
        }

        .form-label {
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 8px;
            display: block;
        }

        .form-control {
            border-radius: var(--radius-sm);
            border: 1px solid var(--border-color);
            padding: 12px 15px;
            font-size: 16px;
            transition: border-color 0.3s;
            width: 100%;
        }

        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(147, 197, 114, 0.25);
            outline: none;
        }

        .btn-donate {
            background-color: var(--primary-color);
            border-radius: var(--radius-lg);
            padding: 14px;
            font-size: 17px;
            color: white;
            width: 100%;
            border: none;
            transition: all 0.3s ease;
            cursor: pointer;
            font-weight: 600;
            margin-top: 10px;
        }

        .btn-donate:hover:not(:disabled) {
            background-color: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(147, 197, 114, 0.3);
        }

        .btn-donate:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        .payment-methods {
            margin: 30px 0;
        }

        .payment-tabs {
            display: flex;
            border-bottom: 2px solid var(--border-color);
            margin-bottom: 25px;
            gap: 10px;
        }

        .payment-tab {
            flex: 1;
            text-align: center;
            padding: 15px;
            background: none;
            border: none;
            font-weight: 600;
            color: var(--text-light);
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
            font-size: 16px;
        }

        .payment-tab.active {
            color: var(--primary-color);
        }

        .payment-tab.active::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            width: 100%;
            height: 3px;
            background: var(--primary-color);
        }

        .payment-tab:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .payment-content {
            display: none;
            padding: 25px;
            background: #f8f9fa;
            border-radius: var(--radius-sm);
        }

        .payment-content.active {
            display: block;
        }

        .card-element-container {
            border: 1px solid var(--border-color);
            padding: 20px;
            border-radius: var(--radius-sm);
            background: white;
            margin-bottom: 20px;
        }

        #card-errors {
            color: var(--danger-color);
            font-size: 14px;
            margin-top: 10px;
            min-height: 20px;
        }

        .payment-loader {
            display: none;
            text-align: center;
            padding: 30px;
            background: white;
            border-radius: var(--radius-sm);
            margin: 20px 0;
            border: 2px dashed var(--primary-color);
        }

        .payment-loader.show {
            display: block;
        }

        .spinner-border {
            width: 3rem;
            height: 3rem;
            border: 0.4em solid currentColor;
            border-right-color: transparent;
            border-radius: 50%;
            animation: spinner-border 0.75s linear infinite;
        }

        @keyframes spinner-border {
            to { transform: rotate(360deg); }
        }

        .alert {
            border-radius: var(--radius-sm);
            padding: 15px;
            margin-bottom: 20px;
        }

        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border-left: 4px solid var(--success-color);
        }

        .alert-danger {
            background-color: #f8d7da;
            color: #721c24;
            border-left: 4px solid var(--danger-color);
        }

        .alert-info {
            background-color: #d1ecf1;
            color: #0c5460;
            border-left: 4px solid #17a2b8;
        }

        .alert-warning {
            background-color: #fff3cd;
            color: #856404;
            border-left: 4px solid #ffc107;
        }

        @media (max-width: 768px) {
            .payment-tabs {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>

<section class="donate-hero">
    <div class="container">
        <h1><i class="fas fa-hand-holding-heart"></i> Soutenez une Initiative</h1>
        <p>Chaque don contribue à faire grandir un projet 🌍</p>
    </div>
</section>

<main class="container donate-section">
    <div class="row g-4 justify-content-center">
        
        <div class="col-lg-5">
            <div class="donate-card">
                <h3 class="donate-title">
                    <i class="fas fa-seedling text-success"></i> Pourquoi faire un don ?
                </h3>
                <p class="text-muted mb-4">
                    WeConnect soutient les projets solidaires. Votre aide crée un impact réel.
                </p>
                <ul class="text-muted list-unstyled mb-4">
                    <li class="mb-3">
                        <i class="fas fa-hands-helping text-success me-2"></i>
                        Actions sociales locales
                    </li>
                    <li class="mb-3">
                        <i class="fas fa-book-reader text-success me-2"></i>
                        Contenus engagés
                    </li>
                    <li class="mb-3">
                        <i class="fas fa-leaf text-success me-2"></i>
                        Initiatives citoyennes
                    </li>
                    <p class="text-muted mb-4">
                   Votre contribution finance directement les actions décrites ici. Chaque euro sert à acheter du matériel, rémunérer les intervenants, ou organiser des événements concrets. Vous recevrez un rapport détaillé de l'utilisation des fonds.
                </p>
                </ul>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="donate-card">
                <h3 class="donate-title text-center">
                    <i class="fas fa-donate text-success me-2"></i> Faire un don
                </h3>

                <?php if (!$stripe_installed): ?>
                    <div class="alert alert-warning">
                        <strong><i class="fas fa-exclamation-triangle me-2"></i>Stripe non installé</strong>
                        <p class="mb-0 small">Le paiement par carte n'est pas disponible. Utilisez PayPal ou installez Stripe avec : <code>composer require stripe/stripe-php</code></p>
                    </div>
                <?php endif; ?>

                <?php if ($article): ?>
                    <div class="alert alert-info text-center mb-4">
                        Vous soutenez :<br>
                        <strong><?= htmlspecialchars($article['titre_blog']) ?></strong>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <h5 class="mb-1">✅ Merci pour votre générosité !</h5>
                        <p class="mb-0">Votre don a été enregistré avec succès.</p>
                    </div>
                <?php endif; ?>

                <?php if (!empty($erreurs)): ?>
                    <div class="alert alert-danger">
                        <h5><i class="fas fa-exclamation-triangle me-2"></i>Erreurs</h5>
                        <?php foreach ($erreurs as $err): ?>
                            <div>• <?= htmlspecialchars($err) ?></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" id="donationForm">
                    <input type="hidden" name="id_blog" value="<?= $id_blog ?>">
                    <input type="hidden" name="payment_method" id="payment_method" value="">
                    <input type="hidden" name="payment_id" id="payment_id" value="">

                    <div class="mb-4">
                        <label class="form-label">Montant du don (€)</label>
                        <div class="donate-amount-buttons">
                            <button type="button" class="montant-btn" data-value="5">5 €</button>
                            <button type="button" class="montant-btn" data-value="10">10 €</button>
                            <button type="button" class="montant-btn" data-value="20">20 €</button>
                            <button type="button" class="montant-btn" data-value="50">50 €</button>
                        </div>
                        <input type="number" name="montant" id="montant" class="form-control mt-2" 
                               placeholder="Montant personnalisé" min="1" step="0.01" required>
                    </div>

                    <div class="mb-4">
                        <label class="form-label">Votre nom</label>
                        <input type="text" name="nom" class="form-control" placeholder="Nom complet" required>
                    </div>

                    <div class="mb-4">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" placeholder="exemple@email.com" required>
                    </div>

                    <div class="mb-4">
                        <label class="form-label">Téléphone <span class="text-muted">(optionnel)</span></label>
                        <input type="tel" name="tel" class="form-control" placeholder="Votre numéro">
                    </div>

                    <div class="payment-methods">
                        <h5 class="mb-3">Méthode de paiement</h5>
                        
                        <div class="payment-tabs">
                            <?php if ($stripe_installed): ?>
                            <button type="button" class="payment-tab active" data-tab="card">
                                <i class="far fa-credit-card"></i> Carte bancaire
                            </button>
                            <?php endif; ?>
                            <button type="button" class="payment-tab <?= !$stripe_installed ? 'active' : '' ?>" data-tab="paypal">
                                <i class="fab fa-paypal"></i> PayPal
                            </button>
                        </div>

                        <?php if ($stripe_installed): ?>
                        <div id="card-tab" class="payment-content active">
                            <p class="text-muted small mb-3">
                                <i class="fas fa-lock me-1"></i> Paiement sécurisé par Stripe
                            </p>
                            <div class="card-element-container" id="card-element"></div>
                            <div id="card-errors" role="alert"></div>
                            <button type="button" id="card-submit" class="btn-donate">
                                <i class="far fa-credit-card me-2"></i> Payer par carte
                            </button>
                        </div>
                        <?php endif; ?>

                        <div id="paypal-tab" class="payment-content <?= !$stripe_installed ? 'active' : '' ?>">
                            <p class="text-muted small mb-3">
                                <i class="fas fa-lock me-1"></i> Paiement sécurisé par PayPal
                            </p>
                            <div id="paypal-button-container"></div>
                        </div>
                    </div>

                    <div class="payment-loader" id="paymentLoader">
                        <div class="spinner-border text-success"></div>
                        <p class="mt-3 mb-0">Traitement en cours...</p>
                    </div>
                </form>
            </div>
        </div>
    </div>
</main>

<script>
const STRIPE_INSTALLED = <?= $stripe_installed ? 'true' : 'false' ?>;
const STRIPE_PUBLIC_KEY = 'pk_test_51ScuG1HXpyCMpZqaVdwJUyar4YqMuE5mCuIzIqFeoTCvt8sKPrVfQh2EjcXeCSoMZb4cLBVg6oxQBexJEGekYZrN00CYA75fEg';
const ARTICLE_TITLE = <?= $article ? json_encode($article['titre_blog']) : 'null' ?>;

document.addEventListener('DOMContentLoaded', function() {
    
    // Boutons de montant
    document.querySelectorAll('.montant-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            document.querySelectorAll('.montant-btn').forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            document.getElementById('montant').value = this.dataset.value;
        });
    });

    // Onglets de paiement
    document.querySelectorAll('.payment-tab').forEach(tab => {
        tab.addEventListener('click', function() {
            if (this.disabled) return;
            document.querySelectorAll('.payment-tab').forEach(t => t.classList.remove('active'));
            document.querySelectorAll('.payment-content').forEach(c => c.classList.remove('active'));
            this.classList.add('active');
            document.getElementById(this.dataset.tab + '-tab').classList.add('active');
        });
    });

    // STRIPE (seulement si installé)
    if (STRIPE_INSTALLED) {
        const stripe = Stripe(STRIPE_PUBLIC_KEY);
        const elements = stripe.elements();
        const cardElement = elements.create('card', {
            style: {
                base: {
                    fontSize: '16px',
                    color: '#32325d',
                    fontFamily: '"Segoe UI", sans-serif',
                    '::placeholder': { color: '#aab7c4' }
                },
                invalid: { color: '#dc3545' }
            },
            hidePostalCode: true
        });
        
        cardElement.mount('#card-element');
        
        cardElement.on('change', function(event) {
            const displayError = document.getElementById('card-errors');
            displayError.textContent = event.error ? event.error.message : '';
        });

        document.getElementById('card-submit').addEventListener('click', async function() {
            const montant = document.getElementById('montant').value;
            const nom = document.querySelector('input[name="nom"]').value;
            const email = document.querySelector('input[name="email"]').value;
            
            if (!montant || montant <= 0) {
                alert('Veuillez saisir un montant valide');
                return;
            }
            
            if (!nom || !email) {
                alert('Veuillez remplir tous les champs requis');
                return;
            }
            
            showLoader(true);
            
            try {
                const {paymentMethod, error} = await stripe.createPaymentMethod({
                    type: 'card',
                    card: cardElement,
                    billing_details: {
                        name: nom,
                        email: email
                    }
                });
                
                if (error) {
                    document.getElementById('card-errors').textContent = error.message;
                    showLoader(false);
                    return;
                }
                
                document.getElementById('payment_method').value = 'stripe';
                document.getElementById('payment_id').value = paymentMethod.id;
                document.getElementById('donationForm').submit();
                
            } catch (error) {
                console.error('Erreur:', error);
                showLoader(false);
                alert('Une erreur est survenue. Veuillez réessayer.');
            }
        });
    }

    // PAYPAL
    paypal.Buttons({
        style: {
            layout: 'vertical',
            color: 'gold',
            shape: 'pill',
            height: 45
        },
        createOrder: function(data, actions) {
            const montant = document.getElementById('montant').value || '10.00';
            return actions.order.create({
                purchase_units: [{
                    amount: {
                        value: montant,
                        currency_code: 'EUR'
                    },
                    description: ARTICLE_TITLE ? `Don pour ${ARTICLE_TITLE}` : 'Don'
                }],
                application_context: {
                    shipping_preference: 'NO_SHIPPING'
                }
            });
        },
        onApprove: function(data, actions) {
            showLoader(true);
            return actions.order.capture().then(function(details) {
                document.getElementById('payment_method').value = 'paypal';
                document.getElementById('payment_id').value = details.id;
                
                const nomInput = document.querySelector('input[name="nom"]');
                const emailInput = document.querySelector('input[name="email"]');
                
                if (!nomInput.value && details.payer.name) {
                    nomInput.value = `${details.payer.name.given_name} ${details.payer.name.surname}`;
                }
                if (!emailInput.value && details.payer.email_address) {
                    emailInput.value = details.payer.email_address;
                }
                
                document.getElementById('donationForm').submit();
            });
        },
        onError: function(err) {
            showLoader(false);
            alert('Erreur PayPal. Veuillez réessayer.');
        }
    }).render('#paypal-button-container');
    
    function showLoader(show) {
        const loader = document.getElementById('paymentLoader');
        if (show) {
            loader.classList.add('show');
        } else {
            loader.classList.remove('show');
        }
    }
});
</script>

</body>
</html>