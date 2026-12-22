<?php
/**
 * Simple SMTP Mailer for BloodSave
 * Works with Gmail SMTP without requiring PHPMailer
 */

class SimpleSMTPMailer {
    private $host;
    private $port;
    private $username;
    private $password;
    private $encryption;
    private $socket;
    
    public function __construct($host, $port, $username, $password, $encryption = 'tls') {
        $this->host = $host;
        $this->port = $port;
        $this->username = $username;
        $this->password = $password;
        $this->encryption = $encryption;
    }
    
    public function send($to, $subject, $body, $isHTML = true) {
        try {
            // Create socket connection
            $this->connect();
            
            // SMTP handshake
            $this->command('EHLO ' . $this->host);
            
            // Start TLS if required
            if ($this->encryption === 'tls') {
                $this->command('STARTTLS');
                stream_socket_enable_crypto($this->socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
                $this->command('EHLO ' . $this->host);
            }
            
            // Authenticate
            $this->command('AUTH LOGIN');
            $this->command(base64_encode($this->username));
            $this->command(base64_encode($this->password));
            
            // Send email
            $this->command('MAIL FROM: <' . $this->username . '>');
            $this->command('RCPT TO: <' . $to . '>');
            $this->command('DATA');
            
            // Email headers and body
            $headers = $this->buildHeaders($to, $subject, $isHTML);
            $message = $headers . "\r\n\r\n" . $body . "\r\n.";
            
            fwrite($this->socket, $message . "\r\n");
            $this->getResponse();
            
            $this->command('QUIT');
            fclose($this->socket);
            
            return true;
            
        } catch (Exception $e) {
            error_log("SMTP Error: " . $e->getMessage());
            if ($this->socket) {
                fclose($this->socket);
            }
            return false;
        }
    }
    
    private function connect() {
        $context = stream_context_create([
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            ]
        ]);
        
        $this->socket = stream_socket_client(
            $this->host . ':' . $this->port,
            $errno,
            $errstr,
            30,
            STREAM_CLIENT_CONNECT,
            $context
        );
        
        if (!$this->socket) {
            throw new Exception("Could not connect to SMTP server: $errstr ($errno)");
        }
        
        $this->getResponse();
    }
    
    private function command($command) {
        fwrite($this->socket, $command . "\r\n");
        return $this->getResponse();
    }
    
    private function getResponse() {
        $response = '';
        while ($line = fgets($this->socket, 515)) {
            $response .= $line;
            if (substr($line, 3, 1) === ' ') {
                break;
            }
        }
        
        $code = substr($response, 0, 3);
        if ($code >= 400) {
            throw new Exception("SMTP Error: $response");
        }
        
        return $response;
    }
    
    private function buildHeaders($to, $subject, $isHTML) {
        $headers = [];
        $headers[] = 'From: BloodSave System <' . $this->username . '>';
        $headers[] = 'To: ' . $to;
        $headers[] = 'Subject: ' . $subject;
        $headers[] = 'Date: ' . date('r');
        $headers[] = 'Message-ID: <' . time() . '.' . uniqid() . '@' . $this->host . '>';
        $headers[] = 'MIME-Version: 1.0';
        
        if ($isHTML) {
            $headers[] = 'Content-Type: text/html; charset=UTF-8';
        } else {
            $headers[] = 'Content-Type: text/plain; charset=UTF-8';
        }
        
        $headers[] = 'Content-Transfer-Encoding: 8bit';
        $headers[] = 'X-Mailer: BloodSave SMTP Mailer';
        $headers[] = 'X-Priority: 1';
        
        return implode("\r\n", $headers);
    }
}

/**
 * Send email using SMTP
 */
function sendSMTPEmail($to, $subject, $body, $isHTML = true) {
    $mailer = new SimpleSMTPMailer(
        SMTP_HOST,
        SMTP_PORT,
        SMTP_USERNAME,
        SMTP_PASSWORD,
        SMTP_ENCRYPTION
    );
    
    return $mailer->send($to, $subject, $body, $isHTML);
}

/**
 * Fallback email function with multiple methods
 */
function sendEmailWithFallback($to, $subject, $body, $isHTML = true) {
    // Method 1: Try SMTP first
    if (sendSMTPEmail($to, $subject, $body, $isHTML)) {
        error_log("Email sent successfully via SMTP to: $to");
        return true;
    }
    
    // Method 2: Try mail() function as fallback
    $headers = [];
    $headers[] = 'MIME-Version: 1.0';
    $headers[] = $isHTML ? 'Content-type: text/html; charset=UTF-8' : 'Content-type: text/plain; charset=UTF-8';
    $headers[] = 'From: BloodSave System <' . SMTP_USERNAME . '>';
    $headers[] = 'Reply-To: ' . SMTP_USERNAME;
    $headers[] = 'X-Mailer: BloodSave System';
    
    $headerString = implode("\r\n", $headers);
    
    if (mail($to, $subject, $body, $headerString)) {
        error_log("Email sent successfully via mail() to: $to");
        return true;
    }
    
    error_log("Failed to send email to: $to using both SMTP and mail()");
    return false;
}
?>
