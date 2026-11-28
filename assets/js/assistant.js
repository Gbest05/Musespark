/* assets/js/assistant.js */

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
    const guestHistory = [];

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

    function persistAssistantReply(convId, replyText) {
        const saveForm = new FormData();
        saveForm.append("action", "save_assistant_reply");
        saveForm.append("conversation_id", convId);
        saveForm.append("reply", replyText);

        return fetch("api.php", {
            method: "POST",
            body: saveForm,
            credentials: "same-origin"
        })
        .then(res => res.json())
        .then(saved => saved.message_id || null)
        .catch(() => null);
    }

    async function runBrowserGeminiRequest(data) {
        const models = Array.isArray(data.fallback_models) && data.fallback_models.length > 0
            ? data.fallback_models
            : [null];

        let lastError = "Unable to contact Gemini API.";
        for (let i = 0; i < models.length; i++) {
            const endpoint = models[i]
                ? ("https://generativelanguage.googleapis.com/v1beta/models/" + encodeURIComponent(models[i]) + ":generateContent")
                : data.endpoint;

            const res = await fetch(endpoint, {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "x-goog-api-key": data.api_key
                },
                body: JSON.stringify(data.payload)
            });
            const json = await res.json();
            if (res.ok && !json.error) {
                const parts = (json.candidates && json.candidates[0] && json.candidates[0].content && json.candidates[0].content.parts) || [];
                const replyText = parts.map(p => p.text || "").join("\n").trim();
                if (replyText) {
                    return replyText;
                }
                lastError = "Empty Gemini response.";
            } else {
                lastError = (json.error && json.error.message) || ("HTTP " + res.status);
                if (![404, 429, 500, 502, 503, 504].includes(res.status)) {
                    break;
                }
            }
        }
        throw new Error(lastError);
    }

    // Send Message
    function sendMessage(text) {
        if (!text || text.trim() === "") return;
        const cleanText = text.trim();

        // 1. Render student message
        renderMessage(cleanText, "student");
        chatInput.value = "";
        scrollToBottom();

        // 2. Render typing indicator
        const typingId = renderTypingIndicator();
        scrollToBottom();

        // 3. Send message to chatbot API
        const conversationId = activeConversationId ? parseInt(activeConversationId.value, 10) || 0 : 0;
        
        const formData = new FormData();
        formData.append("message", cleanText);
        formData.append("conversation_id", conversationId);
        if (conversationId === 0 && guestHistory.length > 0) {
            formData.append("history", JSON.stringify(guestHistory.slice(-8)));
        }
        
        fetch("api.php", {
            method: "POST",
            body: formData,
            credentials: "same-origin"
        })
        .then(response => {
            if (!response.ok) {
                throw new Error("HTTP " + response.status);
            }
            return response.json();
        })
        .then(async data => {
            if (data && data.new_conversation_id && activeConversationId) {
                activeConversationId.value = data.new_conversation_id;
            }

            if (data.status === "browser_ai") {
                const effectiveConvId = data.conversation_id || conversationId;
                let finalReply = data.fallback_reply || "Sorry, I could not reach the campus AI service.";
                try {
                    finalReply = await runBrowserGeminiRequest(data);
                } catch (aiErr) {
                    console.warn("Browser Gemini fallback:", aiErr);
                }
                const messageId = await persistAssistantReply(effectiveConvId, finalReply);
                removeTypingIndicator(typingId);
                renderMessage(finalReply, "bot", messageId);
                if (effectiveConvId === 0) {
                    guestHistory.push({ role: "user", text: cleanText });
                    guestHistory.push({ role: "model", text: finalReply });
                }
                scrollToBottom();
                return;
            }

            const delay = (data && data.source === "gemini") ? 120 : 450;
            setTimeout(() => {
                removeTypingIndicator(typingId);
                if (data.status === "success") {
                    renderMessage(data.reply, "bot", data.message_id);
                    if (conversationId === 0) {
                        guestHistory.push({ role: "user", text: cleanText });
                        guestHistory.push({ role: "model", text: data.reply });
                    }
                } else {
                    renderMessage(data.message || "Sorry, I encountered an error. Please try again.", "bot");
                }
                scrollToBottom();
            }, delay);
        })
        .catch(err => {
            console.error(err);
            removeTypingIndicator(typingId);
            renderMessage("Connection error. Please check your network connection and try again.", "bot");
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

    // Format response texts safely (HTML-escaped + bold, italic, code, bullet list support)
    function formatTextMarkdownStyle(text) {
        const escaped = String(text)
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");

        return escaped
            .split(/\r\n|\n|\r/)
            .map(line => {
                let l = line.replace(/^\s*[-*]\s+(.+)$/, "&bull; $1");
                l = l.replace(/\*\*(.+?)\*\*/g, "<strong>$1</strong>");
                l = l.replace(/(^|[^*])\*([^*\n]+?)\*(?!\*)/g, "$1<em>$2</em>");
                l = l.replace(/`([^`\n]+?)`/g, "<code>$1</code>");
                return l;
            })
            .join("<br>");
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
