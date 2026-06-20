// ========================================
// CHATBOT WECONNECT - API INTEGRATED
// ========================================

document.addEventListener('DOMContentLoaded', function () {
    // Inject Chatbot HTML only if it doesn't exist
    if (!document.getElementById('chatbot-window')) {
        const chatbotHTML = `
            <div id="chatbot-button" onclick="toggleChatbot()" style="position: fixed; bottom: 30px; right: 30px; width: 60px; height: 60px; background: var(--pistachio-dark, #7AA959); border-radius: 50%; box-shadow: 0 4px 15px rgba(0,0,0,0.2); cursor: pointer; display: flex; align-items: center; justify-content: center; z-index: 9999; transition: transform 0.3s ease;">
                <i class="fas fa-robot text-white" style="font-size: 28px;"></i>
            </div>

            <div id="chatbot-window" style="display: none; position: fixed; bottom: 100px; right: 30px; width: 350px; height: 500px; background: #fff; border-radius: 20px; box-shadow: 0 10px 40px rgba(0,0,0,0.15); z-index: 9999; flex-direction: column; overflow: hidden; border: 1px solid #eee;">
                
                <!-- HEADER -->
                <div style="background: var(--pistachio-dark, #7AA959); padding: 20px; color: white;">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <div style="width: 40px; height: 40px; background: rgba(255,255,255,0.2); border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                                <i class="fas fa-smile"></i>
                            </div>
                            <div>
                                <h4 style="margin: 0; font-size: 1.1rem;">WeBot</h4>
                                <span style="font-size: 0.8rem; opacity: 0.9;">En ligne - Assistant IA</span>
                            </div>
                        </div>
                        <button onclick="toggleChatbot()" style="background: none; border: none; color: white; cursor: pointer; font-size: 1.2rem;"><i class="fas fa-times"></i></button>
                    </div>
                </div>

                <!-- MESSAGES -->
                <div id="chatbot-messages" style="flex: 1; padding: 20px; overflow-y: auto; background: #f9f9fa;">
                    <div class="bot-message" style="margin-bottom: 15px; max-width: 85%;">
                        <div style="background: white; padding: 15px; border-radius: 0 15px 15px 15px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); color: #444; font-size: 0.95rem; line-height: 1.5;">
                            Bonjour ! 👋<br>Je suis l\'assistant virtuel de WeConnect.<br>Posez-moi une question sur nos actions, le bénévolat ou comment faire un don !
                        </div>
                    </div>
                </div>

                <!-- INPUT -->
                <div style="padding: 15px; background: white; border-top: 1px solid #eee; display: flex; gap: 10px; align-items: center;">
                    <input type="text" id="chatbot-input" onkeypress="handleChatbotEnter(event)" placeholder="Posez votre question..." style="flex: 1; border: 1px solid #eee; padding: 12px 15px; border-radius: 25px; outline: none; font-size: 0.95rem; transition: border 0.3s;">
                    <button onclick="sendChatbotMessage()" id="send-btn" style="background: var(--pistachio-dark, #7AA959); color: white; border: none; width: 45px; height: 45px; border-radius: 50%; display: flex; align-items: center; justify-content: center; cursor: pointer; transition: transform 0.2s;">
                        <i class="fas fa-paper-plane"></i>
                    </button>
                </div>
            </div>
        `;
        document.body.insertAdjacentHTML('beforeend', chatbotHTML);
    }
});

function toggleChatbot() {
    const window = document.getElementById('chatbot-window');
    if (window.style.display === 'none') {
        window.style.display = 'flex';
        // Focus input
        setTimeout(() => document.getElementById('chatbot-input').focus(), 100);
    } else {
        window.style.display = 'none';
    }
}

function handleChatbotEnter(event) {
    if (event.key === 'Enter') {
        sendChatbotMessage();
    }
}

function addChatMessage(message, isUser = false) {
    const messagesContainer = document.getElementById('chatbot-messages');
    const messageDiv = document.createElement('div');

    // Structure differently for User vs Bot
    if (isUser) {
        messageDiv.style.display = 'flex';
        messageDiv.style.justifyContent = 'flex-end';
        messageDiv.style.marginBottom = '15px';
        messageDiv.innerHTML = `
            <div style="background: var(--pistachio-dark, #7AA959); color: white; padding: 12px 18px; border-radius: 15px 15px 0 15px; max-width: 80%; box-shadow: 0 2px 5px rgba(122, 169, 89, 0.3); font-size: 0.95rem;">
                ${message}
            </div>
        `;
    } else {
        messageDiv.style.display = 'flex';
        messageDiv.style.marginBottom = '15px';
        messageDiv.innerHTML = `
            <div style="background: white; padding: 15px; border-radius: 0 15px 15px 15px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); color: #444; max-width: 85%; font-size: 0.95rem; line-height: 1.5;">
                ${message}
            </div>
        `;
    }

    messagesContainer.appendChild(messageDiv);
    messagesContainer.scrollTop = messagesContainer.scrollHeight;
}

function showTypingIndicator() {
    const messagesContainer = document.getElementById('chatbot-messages');
    const typingDiv = document.createElement('div');
    typingDiv.id = 'typing-indicator';
    typingDiv.className = 'bot-message';
    typingDiv.style.marginBottom = '15px';
    typingDiv.innerHTML = `
        <div style="background: white; padding: 15px; border-radius: 0 15px 15px 15px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); display: inline-flex; gap: 5px;">
            <span style="width: 8px; height: 8px; background: #ccc; border-radius: 50%; animation: pulse 1s infinite;"></span>
            <span style="width: 8px; height: 8px; background: #ccc; border-radius: 50%; animation: pulse 1s infinite 0.2s;"></span>
            <span style="width: 8px; height: 8px; background: #ccc; border-radius: 50%; animation: pulse 1s infinite 0.4s;"></span>
        </div>
        <style>@keyframes pulse { 0%, 100% { opacity: 0.4; } 50% { opacity: 1; } }</style>
    `;
    messagesContainer.appendChild(typingDiv);
    messagesContainer.scrollTop = messagesContainer.scrollHeight;
}

function removeTypingIndicator() {
    const indicator = document.getElementById('typing-indicator');
    if (indicator) indicator.remove();
}

async function sendChatbotMessage() {
    const input = document.getElementById('chatbot-input');
    const sendBtn = document.getElementById('send-btn');
    const message = input.value.trim();

    if (message === '') return;

    // Disable input
    input.disabled = true;
    sendBtn.style.opacity = '0.5';

    // 1. Show User Message
    addChatMessage(message.replace(/</g, "&lt;"), true); // Basic HTML escape
    input.value = '';

    // 2. Show Typing Indicator
    showTypingIndicator();

    try {
        // 3. Call API
        const response = await fetch('views/FrontOffice/assistant-api.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ question: message })
        });

        const data = await response.json();

        removeTypingIndicator();

        if (data && data.success) {
            // Convert newlines to <br> for display
            const formattedResponse = data.reponse.replace(/\n/g, '<br>');
            addChatMessage(formattedResponse, false);
        } else {
            addChatMessage("Désolé, je rencontre une petite difficulté technique. Réessayez dans un instant !", false);
        }

    } catch (error) {
        console.error("Chatbot Error:", error);
        removeTypingIndicator();
        addChatMessage("Erreur de connexion au serveur. Vérifiez votre connexion.", false);
    } finally {
        input.disabled = false;
        input.focus();
        sendBtn.style.opacity = '1';
    }
}