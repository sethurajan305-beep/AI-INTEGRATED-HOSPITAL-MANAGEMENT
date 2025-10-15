<?php
session_start();
include("../connection.php");

if (!isset($_SESSION["user"]) || $_SESSION['usertype'] != 'p') {
    http_response_code(403);
    exit("Unauthorized access");
}

$useremail = $_SESSION["user"];
$stmt = $database->prepare("SELECT pid FROM patient WHERE pemail=?");
$stmt->bind_param("s", $useremail);
$stmt->execute();
$pid = $stmt->get_result()->fetch_assoc()['pid'];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $userMessage = trim($_POST["message"]);

    // Insert user message into DB
    $insertUser = $database->prepare("INSERT INTO chat_history (pid, sender, message) VALUES (?, 'user', ?)");
    $insertUser->bind_param("is", $pid, $userMessage);
    $insertUser->execute();

    // --- Bilingual responses: English & Tamil ---
    $responses = [
        // English => [English response, Tamil response, Tamil keywords]
        "fever" => ["It sounds like you may have a fever. Stay hydrated and rest. If it persists, consult the General Medicine department.",
                    "உங்களுக்கு காய்ச்சல் இருக்கலாம். போதுமான தண்ணீர் குடித்து ஓய்வெடுக்கவும். நீடித்தால் பொது மருத்துவர் துறையை அணுகவும்.",
                    ["காய்ச்சல்", "சளி", "மழுங்கல்"]],
        "cough" => ["You might have a cough. Try warm fluids and rest. Visit the General Medicine department if it lasts more than 5 days.",
                    "உங்களுக்கு இருமல் இருக்கலாம். சூடான திரவங்களை குடித்து ஓய்வெடுக்கவும். 5 நாட்களுக்கு மேல் நீடித்தால் பொது மருத்துவர் துறையை அணுகவும்.",
                    ["இருமல்", "இருமி"]],
        "cold" => ["You may have a common cold. Stay warm and hydrated. Consult the General Medicine department if needed.",
                   "உங்களுக்கு சாதாரண சளி இருக்கலாம். உடலை சூடாக வைத்துக்கொண்டு தண்ணீர் குடிக்கவும். தேவையெனில் பொது மருத்துவர் துறையை அணுகவும்.",
                   ["சளி", "குளிர்"]],
        "headache" => ["Headaches can result from stress or dehydration. Take rest and drink water. If frequent, consult the Neurology department.",
                        "தலைவலி மனஅழுத்தம் அல்லது நீர்ச்சத்து குறைவால் ஏற்படலாம். ஓய்வெடுத்து தண்ணீர் குடிக்கவும். அடிக்கடி ஏற்பட்டால் நரம்பியல் துறையை அணுகவும்.",
                        ["தலைவலி", "முடிச்சல்"]],
        "chest pain" => ["Chest pain could be serious. Please visit the Cardiology department immediately.",
                         "மார்வலி ஆபத்தானதாக இருக்கலாம். உடனே இதய மருத்துவ (கார்டியாலஜி) துறையை அணுகவும்.",
                         ["மார்வலி", "மார்பு வலி"]],
        "stomach pain" => ["It may be due to indigestion or infection. Consult the Gastroenterology department.",
                           "இது செரிமானக் கோளாறோ அல்லது தொற்றோ ஆக இருக்கலாம். காஸ்ட்ரோஎன்ட்ராலஜி துறையை அணுகவும்.",
                           ["வயிற்று வலி", "அப்பச்சு"]],
        "vomiting" => ["Vomiting can lead to dehydration. Drink fluids and consult the Gastroenterology department if it continues.",
                       "வாந்தி நீரிழப்பை ஏற்படுத்தும். திரவங்களை குடிக்கவும், நீடித்தால் காஸ்ட்ரோஎன்ட்ராலஜி துறையை அணுகவும்.",
                       ["வாந்தி", "விற்று கவிழ்ப்பு"]],
        "rash" => ["Rashes may be allergic or infectious. Consult the Dermatology department.",
                    "சருமத்தில் ஏற்படும் புண்கள் ஒவ்வாமையாலோ அல்லது தொற்றாலோ இருக்கலாம். சருமவியல் (டெர்மடாலஜி) துறையை அணுகவும்.",
                    ["புண்", "கொறி"]],
        "eye pain" => ["Eye pain may be due to strain or infection. Visit the Ophthalmology department.",
                        "கண் வலி அழுத்தம் அல்லது தொற்றால் ஏற்படலாம். கண் மருத்துவ (ஆப்தால்மாலஜி) துறையை அணுகவும்.",
                        ["கண் வலி", "கண்கள்"]],
        "toothache" => ["A toothache may indicate cavity or infection. Visit the Dental department.",
                         "பல் வலி பல் குழிவோ அல்லது தொற்றாலோ இருக்கலாம். பல் மருத்துவ துறையை அணுகவும்.",
                         ["பல் வலி", "பல் கறி"]],
        "back pain" => ["Back pain could be due to strain or posture. Visit the Orthopedics department if it persists.",
                         "முதுகுவலி தசை இழுப்பு அல்லது உடல் நிலைமையால் ஏற்படலாம். நீடித்தால் எலும்பியல் துறையை அணுகவும்.",
                         ["முதுகு வலி", "முடுகுவலி"]],
        "depression" => ["You may be feeling low. Please consult the Psychiatry department.",
                           "உங்களுக்கு மனஅழுத்தம் இருக்கலாம். தயவுசெய்து மனநல (மனையியல்) துறையை அணுகவும்.",
                           ["மன அழுத்தம்", "வேதனை"]],
        "anxiety" => ["Try deep breathing and rest. If it’s frequent, visit the Psychiatry department.",
                       "ஆழ்ந்த சுவாசம் எடுத்து ஓய்வெடுக்கவும். அடிக்கடி ஏற்பட்டால் மனநல துறையை அணுகவும்.",
                       ["பரபரப்பு", "மனம் குழப்பம்"]],
        "covid" => ["COVID-like symptoms detected. Please test and consult General Medicine immediately.",
                     "கோவிட் போன்ற அறிகுறிகள் உள்ளன. தயவுசெய்து பரிசோதனை செய்து பொது மருத்துவர் துறையை உடனே அணுகவும்.",
                     ["கோவிட்", "கொரோனா"]],
    ];

    $found = false;

    foreach ($responses as $keyword => $reply) {
        // Check English keyword
        if (stripos($userMessage, $keyword) !== false) {
            $botReply = " " . $reply[0] . $reply[1];
            $found = true;
            break;
        }

        // Check Tamil keywords
        foreach ($reply[2] as $tamilWord) {
            if (strpos($userMessage, $tamilWord) !== false) {
                $botReply = "🩺 " . $reply[0] . $reply[1];
                $found = true;
                break 2; // exit both loops
            }
        }
    }

    if (!$found) {
        $botReply = "I'm not sure about that symptom. Could you describe how you're feeling in more detail?\n\n🇮🇳 நான் உறுதியாக சொல்ல முடியவில்லை. தயவுசெய்து உங்கள் அறிகுறிகளை மேலும் விவரமாக விளக்கவும்.";
    }

    // Save bot reply in DB
    $insertBot = $database->prepare("INSERT INTO chat_history (pid, sender, message) VALUES (?, 'bot', ?)");
    $insertBot->bind_param("is", $pid, $botReply);
    $insertBot->execute();

    echo nl2br($botReply);
}
?>
