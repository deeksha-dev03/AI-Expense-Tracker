<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chatbot</title>
    <link rel="stylesheet" href="chatbot.css"> <!-- Link to chatbot.css -->
</head>
<body>
    <!-- Chatbot Container -->
    <div class="chat-container" id="chat-box">
        <!-- Chat Header -->
        <div class="chat-header">
            Chatbot
        </div>

        <!-- Chat Messages -->
        <div class="chat-messages" id="chat-messages">
            <!-- Bot Welcome Message -->
            <div class="bot-message">
                <p>Hey! How's it going?</p>
            </div>
        </div>

        <!-- Chat Input -->
        <div class="chat-input-container">
            <input type="text" id="user-input" class="chat-input" placeholder="Message Chatbot...">
            <button class="send-btn" onclick="sendMessage()">Send</button>
        </div>
    </div>

    <script>
        function sendMessage() {
            let userMessage = document.getElementById("user-input").value;
            let chatMessages = document.getElementById("chat-messages");

            // Add user message to the chat
            if (userMessage.trim() !== "") {
                chatMessages.innerHTML += `<div class="user-message">${userMessage}</div>`;
            }

            // Fetch bot response
            fetch("chatbot_response.php", {
                method: "POST",
                headers: { "Content-Type": "application/x-www-form-urlencoded" },
                body: `message=${userMessage}`
            })
            .then(response => response.text())
            .then(data => {
                // Add bot response to the chat
                chatMessages.innerHTML += `<div class="bot-message">${data}</div>`;
                // Scroll to the bottom of the chat
                chatMessages.scrollTop = chatMessages.scrollHeight;
            });

            // Clear the input field
            document.getElementById("user-input").value = "";
        }
    </script>
</body>
</html>