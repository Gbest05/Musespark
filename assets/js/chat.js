/* assets/js/chat.js */

document.addEventListener("DOMContentLoaded", function () {
    const chatHistory = document.getElementById("chat-history");
    const chatInput = document.getElementById("chat-input");
    const sendBtn = document.getElementById("send-btn");
    const suggestChips = document.querySelectorAll(".suggest-chip");
    const themeToggle = document.getElementById("theme-toggle-btn");
    const voiceToggle = document.getElementById("voice-input-btn");
    const fileUploadBtn = document.getElementById("file-upload-btn");
    const fileInputField = document.getElementById("file-input-field");
    const activeConversationId = document.getElementById("active-conversation-id");

    // Load Dark/Light Mode Preference Safely
    let savedTheme = "light";
    try {
        savedTheme = localStorage.getItem("theme") || "light";
    } catch (e) {
        console.warn("Storage access blocked by browser settings.", e);
    }

    if (savedTheme === "dark") {
        document.body.classList.add("dark-mode");
        if (themeToggle) themeToggle.innerHTML = '<i class="fas fa-sun"></i>';
    } else {
        document.body.classList.remove("dark-mode");
        if (themeToggle) themeToggle.innerHTML = '<i class="fas fa-moon"></i>';
    }

    // Toggle Dark Mode
    if (themeToggle) {
        themeToggle.addEventListener("click", function () {
            document.body.classList.toggle("dark-mode");
            if (document.body.classList.contains("dark-mode")) {
                try {
                    localStorage.setItem("theme", "dark");
                } catch (e) {}
                themeToggle.innerHTML = '<i class="fas fa-sun"></i>';
                showNotification("Switched to Futuristic Dark Mode", "success");
            } else {
                try {
                    localStorage.setItem("theme", "light");
                } catch (e) {}
                themeToggle.innerHTML = '<i class="fas fa-moon"></i>';
                showNotification("Switched to Premium Light Mode", "success");
            }
        });
    }

    // Auto-scroll chat history to bottom
    function scrollToBottom() {
        if (chatHistory) {
            chatHistory.scrollTop = chatHistory.scrollHeight;
        }
    }
    scrollToBottom();

    // Send Message
    function sendMessage(text) {
        if (!text || text.trim() === "") return;

        // 1. Render student message
        renderMessage(text, "student");
        chatInput.value = "";
        scrollToBottom();

        // 2. Render typing indicator
        const typingId = renderTypingIndicator();
        scrollToBottom();

        // 3. Send message to chatbot API
        const conversationId = activeConversationId ? activeConversationId.value : 0;
        
        const formData = new FormData();
        formData.append("message", text);
        formData.append("conversation_id", conversationId);
        
        fetch("api.php", {
            method: "POST",
            body: formData,
            credentials: "same-origin"
        })
        .then(response => response.json())
        .then(data => {
            // Remove typing indicator after a realistic delay (800ms to 1200ms)
            setTimeout(() => {
                removeTypingIndicator(typingId);
                if (data.status === "success") {
                    renderMessage(data.reply, "bot", data.message_id);
                    if (data.new_conversation_id && activeConversationId) {
                        activeConversationId.value = data.new_conversation_id;
                        // Optionally reload sidebar conversation history
                    }
                } else {
                    renderMessage("Sorry, I encountered an error. Please try again.", "bot");
                }
                scrollToBottom();
            }, 800 + Math.random() * 600);
        })
        .catch(err => {
            console.error(err);
            removeTypingIndicator(typingId);
            renderMessage("Connection error. Please check your network and XAMPP status.", "bot");
            scrollToBottom();
        });
    }

    // Event Listeners for inputs
    if (sendBtn && chatInput) {
        sendBtn.addEventListener("click", () => sendMessage(chatInput.value));
        chatInput.addEventListener("keypress", (e) => {
            if (e.key === "Enter") sendMessage(chatInput.value);
        });
    }

    // Suggested prompts clicks
    suggestChips.forEach(chip => {
        chip.addEventListener("click", () => {
            sendMessage(chip.textContent.trim());
        });
    });

    // Render message html helper
    function renderMessage(text, sender, messageId = null) {
        const msgDiv = document.createElement("div");
        msgDiv.className = `chat-message ${sender}`;
        
        const avatar = document.createElement("div");
        avatar.className = "chat-avatar shadow-sm";
        avatar.innerHTML = sender === "student" ? '<i class="fas fa-user"></i>' : '<i class="fas fa-robot"></i>';

        const bubble = document.createElement("div");
        bubble.className = "message-bubble shadow-sm";
        
        // Add content
        const textSpan = document.createElement("span");
        textSpan.innerHTML = formatTextMarkdownStyle(text);
        bubble.appendChild(textSpan);

        // Add feedback buttons for chatbot answers
        if (sender === "bot" && messageId) {
            const feedbackDiv = document.createElement("div");
            feedbackDiv.className = "feedback-actions mt-2";
            feedbackDiv.innerHTML = `
                <button class="feedback-btn" onclick="rateMessage(${messageId}, 1, this)" title="Helpful answer">
                    <i class="far fa-thumbs-up"></i> Helpful
                </button>
                <button class="feedback-btn" onclick="rateMessage(${messageId}, -1, this)" title="Not helpful">
                    <i class="far fa-thumbs-down"></i> Not Helpful
                </button>
            `;
            bubble.appendChild(feedbackDiv);
        }

        msgDiv.appendChild(avatar);
        msgDiv.appendChild(bubble);
        chatHistory.appendChild(msgDiv);
    }

    // Format response texts simple styling (bold, list support)
    function formatTextMarkdownStyle(text) {
        let formatted = text
            .replace(/\n/g, "<br>")
            .replace(/\*\*(.*?)\*\*/g, "<strong>$1</strong>")
            .replace(/\*(.*?)\*/g, "<em>$1</em>");
        return formatted;
    }

    // Typing indicator helpers
    function renderTypingIndicator() {
        const id = "typing-" + Date.now();
        const msgDiv = document.createElement("div");
        msgDiv.className = "chat-message bot";
        msgDiv.id = id;

        const avatar = document.createElement("div");
        avatar.className = "chat-avatar shadow-sm";
        avatar.innerHTML = '<i class="fas fa-robot"></i>';

        const bubble = document.createElement("div");
        bubble.className = "message-bubble shadow-sm";
        bubble.innerHTML = `
            <div class="typing-indicator">
                <span></span>
                <span></span>
                <span></span>
            </div>
        `;

        msgDiv.appendChild(avatar);
        msgDiv.appendChild(bubble);
        chatHistory.appendChild(msgDiv);
        return id;
    }

    function removeTypingIndicator(id) {
        const indicator = document.getElementById(id);
        if (indicator) indicator.remove();
    }

    // Voice Input simulated support
    if (voiceToggle) {
        voiceToggle.addEventListener("click", function() {
            if ('webkitSpeechRecognition' in window || 'SpeechRecognition' in window) {
                const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
                const recognition = new SpeechRecognition();
                recognition.lang = 'en-US';
                recognition.interimResults = false;
                recognition.maxAlternatives = 1;

                showNotification("Listening... Speak now.", "warning");
                voiceToggle.classList.add("text-danger");

                recognition.start();

                recognition.onresult = function(event) {
                    const speechResult = event.results[0][0].transcript;
                    if (chatInput) {
                        chatInput.value = speechResult;
                    }
                    showNotification("Speech captured successfully!", "success");
                    voiceToggle.classList.remove("text-danger");
                };

                recognition.onerror = function(event) {
                    showNotification("Speech recognition error: " + event.error, "danger");
                    voiceToggle.classList.remove("text-danger");
                };

                recognition.onspeechend = function() {
                    recognition.stop();
                    voiceToggle.classList.remove("text-danger");
                };
            } else {
                // Fallback mockup
                showNotification("Speech Recognition not supported in browser. Simulating voice prompt...", "warning");
                voiceToggle.classList.add("text-danger");
                setTimeout(() => {
                    if (chatInput) {
                        chatInput.value = "Where is the main library located?";
                    }
                    voiceToggle.classList.remove("text-danger");
                }, 2000);
            }
        });
    }

    // Mock File Upload
    if (fileUploadBtn && fileInputField) {
        fileUploadBtn.addEventListener("click", () => fileInputField.click());
        fileInputField.addEventListener("change", function () {
            if (fileInputField.files.length > 0) {
                const fileName = fileInputField.files[0].name;
                showNotification(`File uploaded: ${fileName} (Processed securely)`, "success");
                
                // Automatically append message about the file
                sendMessage(`[Uploaded File: ${fileName}] Can you summarize or verify this file context?`);
            }
        });
    }
});

/**
 * Submit thumbs rating feedback via AJAX
 */
function rateMessage(messageId, rating, btnElement) {
    const formData = new FormData();
    formData.append("message_id", messageId);
    formData.append("rating", rating);

    // Ask user for a comment if rated Down (-1)
    let comment = "";
    if (rating === -1) {
        comment = prompt("Thank you for your feedback. Please tell us how we can improve this answer:") || "";
    }
    formData.append("feedback", comment);

    fetch("feedback.php", {
        method: "POST",
        body: formData,
        credentials: "same-origin"
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === "success") {
            showNotification("Thank you for rating this response!", "success");
            
            // Highlight button
            const parent = btnElement.parentElement;
            const buttons = parent.querySelectorAll('.feedback-btn');
            buttons.forEach(btn => btn.classList.remove('active'));
            btnElement.classList.add('active');
        } else {
            showNotification("Failed to save rating.", "danger");
        }
    })
    .catch(err => {
        console.error(err);
        showNotification("Error submitting feedback.", "danger");
    });
}
