<?php
session_start();
if (!isset($_SESSION["user"]) || $_SESSION['usertype'] != 'p') {
    header("location: ../login.php");
    exit;
}

include("../connection.php");

$useremail = $_SESSION["user"];
$stmt = $database->prepare("SELECT pid FROM patient WHERE pemail=?");
$stmt->bind_param("s", $useremail);
$stmt->execute();
$pid = $stmt->get_result()->fetch_assoc()['pid'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>AI Health Chatbot</title>
<link rel="stylesheet" href="../css/main.css">
<style>
.chat-container {
    width: 80%;
    margin: 30px auto;
    background: #f9f9f9;
    border-radius: 10px;
    padding: 20px;
}
.chat-box {
    height: 400px;
    overflow-y: auto;
    background: white;
    padding: 10px;
    border-radius: 8px;
    margin-bottom: 10px;
}
.message {
    margin: 8px 0;
}
.user { text-align: right; color: #333; }
.bot { text-align: left; color: #007bff; }
input, button {
    padding: 10px;
    border-radius: 8px;
    border: 1px solid #ccc;
}
</style>
</head>
<body>
<div class="chat-container">
    <h2> AI Health Chatbot</h2>
    <div class="chat-box" id="chatBox"><?php
// Load previous chat history
$chatQuery = $database->prepare("SELECT sender, message, timestamp FROM chat_history WHERE pid=? ORDER BY timestamp ASC");
$chatQuery->bind_param("i", $pid);
$chatQuery->execute();
$result = $chatQuery->get_result();

while ($row = $result->fetch_assoc()) {
    $cls = ($row['sender'] == 'user') ? 'user' : 'bot';
    echo "<div class='message $cls'>" . ucfirst($row['sender']) . ": " . htmlspecialchars($row['message']) . "</div>";
}
?></div>
    <input type="text" id="userInput" placeholder="Describe your symptoms..." style="width:70%;">
    <button onclick="sendMessage()">Send</button>
    <button onclick="startVoice()">🎤 Speak</button>
</div>

<script>
let synth = window.speechSynthesis;
let voices = [];

function loadVoices() {
    voices = synth.getVoices();
    if (!voices.length) {
        synth.onvoiceschanged = () => {
            voices = synth.getVoices();
        };
    }
}

loadVoices();

function sendMessage() {
    const input = document.getElementById("userInput");
    const msg = input.value.trim();
    if(!msg) return;

    addMessage("You: " + msg, "user");
    input.value = "";

    fetch("chatbot_backend.php", {
        method: "POST",
        headers: {"Content-Type": "application/x-www-form-urlencoded"},
        body: "message=" + encodeURIComponent(msg)
    })
    .then(res => res.text())
    .then(reply => {
        addMessage("Bot: " + reply, "bot");
        speak(reply);
    });
}

function addMessage(text, cls){
    const box = document.getElementById("chatBox");
    const div = document.createElement("div");
    div.className = "message " + cls;
    div.innerText = text;
    box.appendChild(div);
    box.scrollTop = box.scrollHeight;
}

function speak(text){
    const utter = new SpeechSynthesisUtterance(text);

    // Split into lines to detect language separately
    const lines = text.split("\n").filter(l => l.trim());
    for(let i = 0; i < lines.length; i++){
        let line = lines[i];
        const isTamil = /[\u0B80-\u0BFF]/.test(line);
        let voice;

        if(isTamil){
            voice = voices.find(v => v.lang === "ta-IN") || voices.find(v => v.lang.startsWith("en")) || null;
            utter.lang = "ta-IN";
        } else {
            voice = voices.find(v => v.lang.startsWith("en")) || null;
            utter.lang = "en-IN";
        }

        if(voice) utter.voice = voice;
    }

    synth.speak(utter);
}

function startVoice() {
    const recognition = new(window.SpeechRecognition || window.webkitSpeechRecognition)();
    
    // Bilingual: try Tamil first, fallback to English
    recognition.lang = 'ta-IN'; 
    recognition.start();

    recognition.onerror = function() {
        // If Tamil recognition fails, fallback to English
        recognition.lang = 'en-IN';
        recognition.start();
    };

    recognition.onresult = function(event){
        const transcript = event.results[0][0].transcript;
        document.getElementById("userInput").value = transcript;
        sendMessage();
    }
}
</script>

</body>
</html>
