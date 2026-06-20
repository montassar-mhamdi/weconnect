// =======================
// Gestion de l'assistant flottant
// =======================

function openAssistant() {
    const modal = document.getElementById('assistantModal');
    const overlay = document.getElementById('assistantOverlay');
    const fab = document.getElementById('assistantFab');
    
    if (modal) modal.classList.add('open');
    if (overlay) overlay.classList.add('active');
    if (fab) fab.classList.add('assistant-pulse');
    
    setTimeout(() => {
        const input = document.getElementById('assistantInput');
        if (input) input.focus();
    }, 300);
}

function closeAssistant() {
    const modal = document.getElementById('assistantModal');
    const overlay = document.getElementById('assistantOverlay');
    const fab = document.getElementById('assistantFab');
    
    if (modal) modal.classList.remove('open');
    if (overlay) overlay.classList.remove('active');
    if (fab) fab.classList.remove('assistant-pulse');
}

const fabBtn = document.getElementById('assistantFab');
if (fabBtn) {
    fabBtn.addEventListener('click', openAssistant);
}

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeAssistant();
    }
});

// =======================
// Assistant IA intelligent
// =======================

function quickAction(action) {
    const input = document.getElementById('assistantInput');
    if (!input) return;
    input.value = action;
    sendAssistantMessage();
}

function showTyping() {
    const el = document.getElementById('typingIndicator');
    if (el) {
        el.style.display = 'block';
        const messages = document.getElementById('assistantMessages');
        if (messages) {
            setTimeout(() => {
                messages.scrollTo({
                    top: messages.scrollHeight,
                    behavior: 'smooth'
                });
            }, 100);
        }
    }
}

function hideTyping() {
    const el = document.getElementById('typingIndicator');
    if (el) {
        el.style.display = 'none';
    }
}

function escapeHTML(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function addAssistantMessage(text, type = 'bot') {
    const messages = document.getElementById('assistantMessages');
    if (!messages) return;

    const messageDiv = document.createElement('div');
    messageDiv.className = `message ${type}-message`;
    
    if (typeof text === 'string') {
        if (type === 'user') {
            messageDiv.textContent = text;
        } else {
            messageDiv.innerHTML = text;
        }
    } else {
        messageDiv.appendChild(text);
    }
    
    messages.appendChild(messageDiv);
    setTimeout(() => {
        messages.scrollTo({
            top: messages.scrollHeight,
            behavior: 'smooth'
        });
    }, 100);
}

function findArticlesByKeyword(keyword) {
    if (!window.blogData || !window.blogData.articles) return [];
    return window.blogData.articles.filter(article => 
        (article.titre && article.titre.toLowerCase().includes(keyword.toLowerCase())) ||
        (article.categorie && article.categorie.toLowerCase().includes(keyword.toLowerCase()))
    );
}

function createArticleSuggestion(article) {
    const div = document.createElement('div');
    div.className = 'article-suggestion';
    div.style.cursor = 'pointer';
    if (article && article.id) {
        div.onclick = () => window.location.href = `article.php?id=${encodeURIComponent(article.id)}`;
    }
    const titre = article && article.titre ? article.titre : 'Article sans titre';
    const categorie = article && article.categorie ? article.categorie : 'Non catégorisé';
    div.innerHTML = `
        <div class="suggestion-title">${escapeHTML(titre)}</div>
        <div class="suggestion-category">📂 ${escapeHTML(categorie)}</div>
    `;
    return div;
}

// Fonction pour détecter les questions sur les dons
function isDonQuestion(message) {
    const lowerMessage = message.toLowerCase().trim();
    
    // Liste exhaustive de détection
    const donPatterns = [
        'don', 'dons', 'donner', 'donation', 'donations',
        'role des dons', 'rôle des dons', 'role de don', 'rôle de don',
        'c\'est quoi un don', 'c est quoi un don',
        'qu\'est ce qu\'un don', 'qu est ce qu un don',
        'qu\'est-ce qu\'un don', 'qu est-ce qu un don',
        'à quoi servent les dons', 'a quoi servent les dons',
        'à quoi sert un don', 'a quoi sert un don',
        'pourquoi donner', 'pourquoi les dons', 'pourquoi faire un don',
        'faire un don', 'faire une donation',
        'soutien financier', 'contribuer financièrement',
        'comment donner', 'comment faire un don',
        'argent pour', 'soutenir financièrement'
    ];
    
    // Vérifier si un des patterns existe dans le message
    for (let pattern of donPatterns) {
        if (lowerMessage.includes(pattern)) {
            console.log('✅ Détection DON avec pattern:', pattern);
            return true;
        }
    }
    
    // Vérifier avec regex pour mots entiers
    if (/\b(don|dons|donner|donation)\b/.test(lowerMessage)) {
        console.log('✅ Détection DON avec regex');
        return true;
    }
    
    console.log('❌ Pas de détection DON pour:', message);
    return false;
}

function processAssistantMessage(message) {
    try {
        const lowerMessage = message.toLowerCase().trim();
        
        console.log('🔍 Message reçu:', message);
        console.log('🔍 Message en minuscules:', lowerMessage);
        
        showTyping();
        
        setTimeout(() => {
            hideTyping();
            
            // 1) Salutations
            if (lowerMessage.match(/\b(bonjour|salut|hello|bonsoir|hey|hi)\b/)) {
                console.log('✅ Détection: Salutation');
                const response = '👋 Bonjour ! Je suis ravi de vous aider. Que souhaitez-vous découvrir sur notre blog de solidarité ?';
                addAssistantMessage(response, 'bot');
                return;
            }
            
            // 2) DONS - PRIORITÉ ABSOLUE
            if (isDonQuestion(message)) {
                console.log('✅✅✅ TRAITEMENT DONS ACTIVÉ');
                
                const response = `💰 <strong>Rôle des dons sur WeConnect</strong><br><br>
                    Les dons jouent un rôle essentiel dans notre écosystème de solidarité :<br><br>
                    
                    📌 <strong>Pour les associations :</strong><br>
                    • 💡 Financer des projets solidaires concrets<br>
                    • 🏗️ Soutenir le développement de nouvelles initiatives<br>
                    • 📊 Assurer la pérennité des actions en cours<br>
                    • 🚀 Permettre l'expansion des programmes existants<br><br>
                    
                    📌 <strong>Pour la plateforme WeConnect :</strong><br>
                    • 🔧 Maintenir et améliorer la plateforme<br>
                    • 🌐 Développer de nouvelles fonctionnalités<br>
                    • 📢 Promouvoir la solidarité auprès d'un plus large public<br>
                    • 🤝 Faciliter toujours plus de connexions solidaires<br><br>
                    
                    📌 <strong>Pour les bénéficiaires :</strong><br>
                    • 🏠 Fournir une aide directe et immédiate<br>
                    • 📚 Soutenir des programmes éducatifs et sociaux<br>
                    • 🏥 Contribuer à des actions de santé et bien-être<br>
                    • 🍽️ Assurer une sécurité alimentaire et matérielle<br><br>
                    
                    💚 <em>Chaque don, quel que soit son montant, participe à créer un impact social positif et durable.</em><br><br>
                    
                    Vous souhaitez faire un don ou en savoir plus sur nos canaux de collecte ?`;
                
                const responseDiv = document.createElement('div');
                responseDiv.innerHTML = response;
                
                const buttonContainer = document.createElement('div');
                buttonContainer.className = 'assistant-buttons';
                buttonContainer.style.marginTop = '15px';
                buttonContainer.style.display = 'flex';
                buttonContainer.style.gap = '10px';
                buttonContainer.style.flexWrap = 'wrap';
                
                const donateBtn = document.createElement('button');
                donateBtn.innerHTML = '💰 Faire un don';
                donateBtn.style.padding = '10px 20px';
                donateBtn.style.backgroundColor = '#93C572';
                donateBtn.style.color = 'white';
                donateBtn.style.border = 'none';
                donateBtn.style.borderRadius = '8px';
                donateBtn.style.cursor = 'pointer';
                donateBtn.style.fontWeight = '500';
                donateBtn.style.transition = 'all 0.3s ease';
                donateBtn.onmouseover = function() { this.style.backgroundColor = '#7FB05B'; };
                donateBtn.onmouseout = function() { this.style.backgroundColor = '#93C572'; };
                donateBtn.onclick = () => {
                    window.location.href = 'dons.php';
                };
                
                const learnMoreBtn = document.createElement('button');
                learnMoreBtn.innerHTML = '📚 En savoir plus';
                learnMoreBtn.style.padding = '10px 20px';
                learnMoreBtn.style.backgroundColor = '#f0f0f0';
                learnMoreBtn.style.color = '#333';
                learnMoreBtn.style.border = 'none';
                learnMoreBtn.style.borderRadius = '8px';
                learnMoreBtn.style.cursor = 'pointer';
                learnMoreBtn.style.fontWeight = '500';
                learnMoreBtn.style.transition = 'all 0.3s ease';
                learnMoreBtn.onmouseover = function() { this.style.backgroundColor = '#e0e0e0'; };
                learnMoreBtn.onmouseout = function() { this.style.backgroundColor = '#f0f0f0'; };
                learnMoreBtn.onclick = () => {
                    const articles = findArticlesByKeyword('don');
                    if (articles.length > 0) {
                        addAssistantMessage('📚 <strong>Voici nos articles sur les dons :</strong><br><br>', 'bot');
                        articles.slice(0, 3).forEach(article => {
                            const suggestion = createArticleSuggestion(article);
                            addAssistantMessage(suggestion, 'bot');
                        });
                    } else {
                        addAssistantMessage('Actuellement, nous n\'avons pas d\'articles spécifiques sur les dons, mais nous travaillons à en ajouter !', 'bot');
                    }
                };
                
                buttonContainer.appendChild(donateBtn);
                buttonContainer.appendChild(learnMoreBtn);
                responseDiv.appendChild(buttonContainer);
                
                addAssistantMessage(responseDiv, 'bot');
                return;
            }
            
            // 3) Présentation WeConnect
            if (lowerMessage.includes('weconnect') || lowerMessage.includes('we connect') || 
                lowerMessage.includes('c\'est quoi weconnect') || lowerMessage.includes('qu\'est ce que weconnect')) {
                console.log('✅ Détection: WeConnect');
                const response = `🤝 <strong>WeConnect - Plateforme de Solidarité</strong><br><br>
                    WeConnect est une plateforme innovante qui met en relation bénévoles et associations pour créer un impact social positif.<br><br>
                    
                    📌 <strong>Nos missions :</strong><br>
                    • Faciliter le bénévolat<br>
                    • Soutenir les associations<br>
                    • Créer des liens solidaires<br>
                    • Promouvoir l'entraide communautaire<br><br>
                    
                    🌍 <em>Rejoignez notre communauté pour faire la différence !</em>`;
                addAssistantMessage(response, 'bot');
                return;
            }
            
            // 4) Articles récents
            if ((lowerMessage.includes('article') || lowerMessage.includes('blog')) && 
                (lowerMessage.includes('récent') || lowerMessage.includes('dernier') || lowerMessage.includes('nouveau'))) {
                console.log('✅ Détection: Articles récents');
                const response = '📰 <strong>Voici nos articles les plus récents :</strong><br><br>';
                addAssistantMessage(response, 'bot');
                if (window.blogData && window.blogData.recentArticles) {
                    window.blogData.recentArticles.forEach(article => {
                        const suggestion = createArticleSuggestion(article);
                        addAssistantMessage(suggestion, 'bot');
                    });
                }
                addAssistantMessage('Quel article vous intéresse ? Cliquez dessus pour le lire !', 'bot');
                return;
            }
            
            // 5) Catégories
            if (lowerMessage.includes('catégorie') || lowerMessage.includes('categorie')) {
                console.log('✅ Détection: Catégories');
                let response = '📂 <strong>Nos catégories :</strong><br><br>';
                if (window.blogData && window.blogData.categories) {
                    window.blogData.categories.forEach(cat => {
                        response += `• <a href="blog.php?categorie=${encodeURIComponent(cat)}" style="color: #93C572; text-decoration: none;">${escapeHTML(cat)}</a><br>`;
                    });
                }
                response += '<br>Quelle catégorie vous intéresse ?';
                addAssistantMessage(response, 'bot');
                return;
            }
            
            // 6) Solidarité
            if (lowerMessage.match(/\b(solidarité|solidarite|entraide|humanitaire)\b/)) {
                console.log('✅ Détection: Solidarité');
                const articles = findArticlesByKeyword('solidarité');
                if (articles.length > 0) {
                    const response = `🤝 <strong>Articles sur la solidarité (${articles.length} trouvés) :</strong><br><br>`;
                    addAssistantMessage(response, 'bot');
                    articles.slice(0, 3).forEach(article => {
                        const suggestion = createArticleSuggestion(article);
                        addAssistantMessage(suggestion, 'bot');
                    });
                } else {
                    addAssistantMessage('🤝 <strong>La solidarité est au cœur de notre mission !</strong><br><br>Découvrez nos articles pour en savoir plus.', 'bot');
                }
                return;
            }
            
            // 7) Bénévolat
            if (lowerMessage.match(/\b(bénévolat|benevolat|volontariat|volontaire|bénévole|benevole|engagement|engager)\b/)) {
                console.log('✅ Détection: Bénévolat');
                const articles = findArticlesByKeyword('bénévolat');
                if (articles.length > 0) {
                    const response = `👥 <strong>Articles sur le bénévolat (${articles.length} trouvés) :</strong><br><br>`;
                    addAssistantMessage(response, 'bot');
                    articles.slice(0, 3).forEach(article => {
                        const suggestion = createArticleSuggestion(article);
                        addAssistantMessage(suggestion, 'bot');
                    });
                } else {
                    addAssistantMessage('👥 <strong>Le bénévolat transforme des vies !</strong><br><br>Découvrez comment vous engager.', 'bot');
                }
                return;
            }
            
            // 8) Associations
            if (lowerMessage.match(/\b(association|associations|organisme|ong)\b/)) {
                console.log('✅ Détection: Associations');
                const articles = findArticlesByKeyword('association');
                if (articles.length > 0) {
                    const response = `🏢 <strong>Articles sur les associations (${articles.length} trouvés) :</strong><br><br>`;
                    addAssistantMessage(response, 'bot');
                    articles.slice(0, 3).forEach(article => {
                        const suggestion = createArticleSuggestion(article);
                        addAssistantMessage(suggestion, 'bot');
                    });
                } else {
                    addAssistantMessage('🏢 <strong>Les associations sont nos partenaires essentiels !</strong>', 'bot');
                }
                return;
            }
            
            // 9) Remerciements
            if (lowerMessage.match(/\b(merci|thanks|thank you)\b/)) {
                console.log('✅ Détection: Remerciements');
                addAssistantMessage('😊 Je suis heureux de vous avoir aidé ! N\'hésitez pas si vous avez d\'autres questions.', 'bot');
                return;
            }
            
            // 10) Aide
            if (lowerMessage.match(/\b(aide|help|aider|que peux-tu faire|que peux tu faire)\b/)) {
                console.log('✅ Détection: Aide');
                const response = `ℹ️ <strong>Je peux vous aider avec :</strong><br><br>
                    • 🔍 Recherche d'articles par thème<br>
                    • 📂 Navigation par catégories<br>
                    • 🤝 Informations sur WeConnect<br>
                    • 👥 Questions sur le bénévolat<br>
                    • 🏢 Informations sur les associations<br>
                    • 🌍 Conseils en solidarité<br>
                    • 💰 Rôle des dons sur la plateforme<br><br>
                    <em>N'hésitez pas à me poser vos questions !</em>`;
                addAssistantMessage(response, 'bot');
                return;
            }
            
            // 11) Recherche d'articles
            console.log('🔍 Tentative de recherche d\'articles...');
            const foundArticles = findArticlesByKeyword(message);
            if (foundArticles.length > 0) {
                console.log('✅ Articles trouvés:', foundArticles.length);
                const response = `🔍 <strong>J'ai trouvé ${foundArticles.length} article(s) correspondant à "${escapeHTML(message)}" :</strong><br><br>`;
                addAssistantMessage(response, 'bot');
                foundArticles.slice(0, 3).forEach(article => {
                    const suggestion = createArticleSuggestion(article);
                    addAssistantMessage(suggestion, 'bot');
                });
                return;
            }
            
            // 12) Message par défaut
            console.log('❌ Aucune correspondance trouvée');
            const response = `🤔 Je ne suis pas sûr de comprendre. Je peux vous aider à :<br><br>
                • 🔍 Trouver des articles spécifiques<br>
                • 📂 Explorer les catégories<br>
                • 🤝 Vous parler de WeConnect<br>
                • 👥 Répondre à vos questions sur la solidarité<br>
                • 💰 Expliquer le rôle des dons<br>
                • 🏢 Informer sur les associations<br>
                • 🌍 Donner des conseils en bénévolat<br><br>
                Essayez avec des mots comme <strong>"bénévolat"</strong>, <strong>"solidarité"</strong>, <strong>"dons"</strong> ou <strong>"WeConnect"</strong> !`;
            addAssistantMessage(response, 'bot');
            
        }, 800 + Math.random() * 800);
    } catch (error) {
        console.error('Erreur dans processAssistantMessage:', error);
        addAssistantMessage('Désolé, une erreur s\'est produite. Veuillez réessayer.', 'bot');
    }
}

function sendAssistantMessage() {
    const input = document.getElementById('assistantInput');
    if (!input) return;

    const message = input.value.trim();
    if (message === '') return;
    
    addAssistantMessage(message, 'user');
    processAssistantMessage(message);
    input.value = '';
}

const assistantInput = document.getElementById('assistantInput');
if (assistantInput) {
    assistantInput.addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            sendAssistantMessage();
        }
    });
}

// =======================
// Scripts existants
// =======================

document.addEventListener('DOMContentLoaded', function() {
    const sidebarJoinBtn = document.getElementById('sidebarJoinBtn');
    const subscribeBtn = document.getElementById('subscribeBtn');
    
    if (sidebarJoinBtn) {
        sidebarJoinBtn.addEventListener('click', () => window.location.href = 'inscription.html');
    }
    
    if (subscribeBtn) {
        subscribeBtn.addEventListener('click', () => {
            const emailInput = document.getElementById('newsletterEmail');
            const email = emailInput ? emailInput.value.trim() : '';
            if (email) {
                alert(`Merci ! Vous êtes maintenant abonné avec l'email: ${email}`);
            } else {
                alert('Veuillez entrer votre email');
            }
        });
    }
    
    const assistantFab = document.getElementById('assistantFab');
    if (assistantFab) {
        setTimeout(() => {
            assistantFab.classList.add('assistant-pulse');
            setTimeout(() => {
                assistantFab.classList.remove('assistant-pulse');
            }, 3000);
        }, 2000);
    }
});