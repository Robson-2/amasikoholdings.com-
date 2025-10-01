<?php
header('Content-Type: application/json');

$file = "messages.json";
$uploadDir = "uploads/";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name    = htmlspecialchars($_POST['name'] ?? '');
    $email   = htmlspecialchars($_POST['email'] ?? '');
    $message = htmlspecialchars($_POST['message'] ?? '');

    if (empty($name) || empty($email) || empty($message)) {
        echo json_encode(["status" => "error", "message" => "All fields are required."]);
        exit;
    }

    // Handle file upload
    $filePath = "";
    if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $fileName = time() . "_" . basename($_FILES["attachment"]["name"]);
        $targetFile = $uploadDir . $fileName;

        if (move_uploaded_file($_FILES["attachment"]["tmp_name"], $targetFile)) {
            $filePath = $targetFile;
        }
    }

    // Save to JSON
    $newEntry = [
        "name" => $name,
        "email" => $email,
        "message" => $message,
        "file" => $filePath,
        "created_at" => date("Y-m-d H:i:s")
    ];

    $data = file_exists($file) ? json_decode(file_get_contents($file), true) : [];
    $data[] = $newEntry;
    file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT));

    // === EMAIL NOTIFICATION WITH ATTACHMENT ===
    $to = "admin@amasikoholdings.com"; // change to your email
    $subject = "New Contact Form Submission";

    $bodyText = "You have a new message from the website:\n\n"
              . "Name: $name\n"
              . "Email: $email\n"
              . "Message:\n$message\n";

    $headers = "From: no-reply@amasikoholdings.com\r\nReply-To: $email";

    // If there is a file, build MIME email
    if (!empty($filePath) && file_exists($filePath)) {
        $fileData = file_get_contents($filePath);
        $fileData = chunk_split(base64_encode($fileData));
        $filename = basename($filePath);

        $boundary = md5(time());

        $headers .= "\r\nMIME-Version: 1.0";
        $headers .= "\r\nContent-Type: multipart/mixed; boundary=\"{$boundary}\"";

        $messageBody  = "--{$boundary}\r\n";
        $messageBody .= "Content-Type: text/plain; charset=\"UTF-8\"\r\n";
        $messageBody .= "Content-Transfer-Encoding: 7bit\r\n\r\n";
        $messageBody .= $bodyText . "\r\n";

        $messageBody .= "--{$boundary}\r\n";
        $messageBody .= "Content-Type: application/octet-stream; name=\"{$filename}\"\r\n";
        $messageBody .= "Content-Transfer-Encoding: base64\r\n";
        $messageBody .= "Content-Disposition: attachment; filename=\"{$filename}\"\r\n\r\n";
        $messageBody .= $fileData . "\r\n";
        $messageBody .= "--{$boundary}--";

        mail($to, $subject, $messageBody, $headers);
    } else {
        // Send without attachment
        mail($to, $subject, $bodyText, $headers);
    }

    echo json_encode(["status" => "success", "message" => "Message saved successfully!"]);
} else {
    echo json_encode(["status" => "error", "message" => "Invalid request"]);
}
?>
