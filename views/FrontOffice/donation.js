/**
 * Gestion des paiements pour la page de don
 */

// ============================================================================
// INITIALISATION
// ============================================================================

const DonationManager = {
    stripe: null,
    cardElement: null,
    
    init() {
        this.initAmountButtons();
        this.initPaymentTabs();
        this.initStripe();
        this.initPayPal();
    },
    
    // ========================================================================
    // MONTANTS
    // ========================================================================
    
    initAmountButtons() {
        document.querySelectorAll('.montant-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                // Désactive tous les boutons
                document.querySelectorAll('.montant-btn').forEach(b => 
                    b.classList.remove('active')
                );
                
                // Active le bouton cliqué
                btn.classList.add('active');
                
                // Met à jour le champ montant
                document.getElementById('montant').value = btn.dataset.value;
            });
        });
    },
    
    // ========================================================================
    // ONGLETS DE PAIEMENT
    // ========================================================================
    
    initPaymentTabs() {
        document.querySelectorAll('.payment-tab').forEach(tab => {
            tab.addEventListener('click', () => {
                // Désactive tous les onglets
                document.querySelectorAll('.payment-tab').forEach(t => 
                    t.classList.remove('active')
                );
                document.querySelectorAll('.payment-content').forEach(c => 
                    c.classList.remove('active')
                );
                
                // Active l'onglet cliqué
                tab.classList.add('active');
                const tabId = tab.dataset.tab;
                document.getElementById(`${tabId}-tab`).classList.add('active');
            });
        });
    },
    
    // ========================================================================
    // STRIPE (CARTE DE CRÉDIT)
    // ========================================================================
    
    initStripe() {
        this.stripe = Stripe(STRIPE_PUBLIC_KEY);
        const elements = this.stripe.elements();
        
        // Créer l'élément carte
        this.cardElement = elements.create('card', {
            style: {
                base: {
                    fontSize: '16px',
                    color: '#32325d',
                    fontFamily: '"Helvetica Neue", Helvetica, sans-serif',
                    '::placeholder': {
                        color: '#aab7c4'
                    }
                },
                invalid: {
                    color: '#dc3545'
                }
            }
        });
        
        this.cardElement.mount('#card-element');
        
        // Gérer les erreurs de carte
        this.cardElement.on('change', ({error}) => {
            const displayError = document.getElementById('card-errors');
            displayError.textContent = error ? error.message : '';
        });
        
        // Bouton de paiement
        document.getElementById('card-submit').addEventListener('click', 
            () => this.handleCardPayment()
        );
    },
    
    async handleCardPayment() {
        const formData = this.getFormData();
        
        // Validation
        const validation = this.validateForm(formData);
        if (!validation.valid) {
            alert(validation.message);
            return;
        }
        
        this.showLoader(true);
        
        try {
            // Créer la méthode de paiement
            const {paymentMethod, error} = await this.stripe.createPaymentMethod({
                type: 'card',
                card: this.cardElement,
                billing_details: {
                    name: formData.nom,
                    email: formData.email
                }
            });
            
            if (error) {
                document.getElementById('card-errors').textContent = error.message;
                this.showLoader(false);
                return;
            }
            
            // Enregistrer les infos de paiement
            document.getElementById('payment_method').value = 'stripe';
            document.getElementById('payment_id').value = paymentMethod.id;
            
            // Soumettre le formulaire
            document.getElementById('donationForm').submit();
            
        } catch (error) {
            console.error('Erreur Stripe:', error);
            this.showLoader(false);
            alert('Une erreur est survenue lors du paiement. Veuillez réessayer.');
        }
    },
    
    // ========================================================================
    // PAYPAL
    // ========================================================================
    
    initPayPal() {
        paypal.Buttons({
            style: {
                layout: 'vertical',
                color: 'gold',
                shape: 'pill',
                label: 'paypal',
                height: 45
            },
            
            createOrder: (data, actions) => {
                const montant = document.getElementById('montant').value || '10.00';
                const description = ARTICLE_TITLE 
                    ? `Don pour ${ARTICLE_TITLE}` 
                    : 'Don pour WeConnect';
                
                return actions.order.create({
                    purchase_units: [{
                        amount: {
                            value: montant,
                            currency_code: 'EUR'
                        },
                        description: description
                    }]
                });
            },
            
            onApprove: (data, actions) => {
                return actions.order.capture().then((details) => {
                    // Enregistrer les infos PayPal
                    document.getElementById('payment_method').value = 'paypal';
                    document.getElementById('payment_id').value = details.id;
                    
                    // Remplir automatiquement les champs si vides
                    this.fillPayPalUserData(details.payer);
                    
                    // Soumettre le formulaire
                    document.getElementById('donationForm').submit();
                });
            },
            
            onError: (err) => {
                console.error('Erreur PayPal:', err);
                alert('Une erreur est survenue avec PayPal. Veuillez réessayer.');
            }
            
        }).render('#paypal-button-container');
    },
    
    fillPayPalUserData(payer) {
        if (!payer) return;
        
        const nomInput = document.querySelector('input[name="nom"]');
        const emailInput = document.querySelector('input[name="email"]');
        
        // Remplir le nom si vide
        if (!nomInput.value && payer.name) {
            const fullName = `${payer.name.given_name} ${payer.name.surname}`;
            nomInput.value = fullName.trim();
        }
        
        // Remplir l'email si vide
        if (!emailInput.value && payer.email_address) {
            emailInput.value = payer.email_address;
        }
    },
    
    // ========================================================================
    // UTILITAIRES
    // ========================================================================
    
    getFormData() {
        return {
            montant: document.getElementById('montant').value,
            nom: document.querySelector('input[name="nom"]').value.trim(),
            email: document.querySelector('input[name="email"]').value.trim()
        };
    },
    
    validateForm(data) {
        if (!data.montant || data.montant <= 0) {
            return {
                valid: false,
                message: 'Veuillez saisir un montant valide'
            };
        }
        
        if (!data.nom) {
            return {
                valid: false,
                message: 'Veuillez renseigner votre nom'
            };
        }
        
        if (!data.email || !this.isValidEmail(data.email)) {
            return {
                valid: false,
                message: 'Veuillez renseigner un email valide'
            };
        }
        
        return {valid: true};
    },
    
    isValidEmail(email) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
    },
    
    showLoader(show) {
        const loader = document.getElementById('paymentLoader');
        loader.style.display = show ? 'block' : 'none';
    }
};

// ============================================================================
// INITIALISATION AU CHARGEMENT DE LA PAGE
// ============================================================================

document.addEventListener('DOMContentLoaded', () => {
    DonationManager.init();
});