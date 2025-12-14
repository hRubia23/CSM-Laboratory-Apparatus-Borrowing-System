<?php

require_once "../database.php";

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class BorrowRequest extends Database {

    public $id = "";
    public $user_id = "";
    public $full_name = "";
    public $course_year = "";
    public $apparatus_id = "";
    public $quantity = "";
    public $borrow_date = "";
    public $return_date = "";
    public $purpose = "";
    public $status = "";

    public function addBorrowRequest() {
        $sql = "INSERT INTO borrow_request (user_id, full_name, course_year, apparatus_id, quantity, borrow_date, return_date, purpose, status) VALUES (:user_id, :full_name, :course_year, :apparatus_id, :quantity, :borrow_date, :return_date, :purpose, :status)";
        $query = $this->connect()->prepare($sql);
        $query->bindParam(":user_id", $this->user_id);
        $query->bindParam(":full_name", $this->full_name);
        $query->bindParam(":course_year", $this->course_year);
        $query->bindParam(":apparatus_id", $this->apparatus_id);
        $query->bindParam(":quantity", $this->quantity);
        $query->bindParam(":borrow_date", $this->borrow_date);
        $query->bindParam(":return_date", $this->return_date);
        $query->bindParam(":purpose", $this->purpose);
        $query->bindParam(":status", $this->status);
        return $query->execute();
    }

    public function viewBorrowRequests($filter = "") {
        $sql = "SELECT br.*, u.username, u.email, a.name FROM borrow_request br JOIN user u ON br.user_id = u.id JOIN apparatus a ON br.apparatus_id = a.id";
        
        if ($filter != "") {
            $sql .= " WHERE br.status = :filter";
        }
        
        $sql .= " ORDER BY br.borrow_date DESC";
        $query = $this->connect()->prepare($sql);
        
        if ($filter != "") {
            $query->bindParam(":filter", $filter);
        }
        
        if ($query->execute()) {
            return $query->fetchAll();
        } else {
            return null;
        }
    }

    public function fetchBorrowRequest($brid) {
        $sql = "SELECT br.*, u.username, u.email, a.name FROM borrow_request br JOIN user u ON br.user_id = u.id JOIN apparatus a ON br.apparatus_id = a.id WHERE br.id = :id";
        $query = $this->connect()->prepare($sql);
        $query->bindParam(":id", $brid);
        
        if ($query->execute()) {
            return $query->fetch();
        } else {
            return null;
        }
    }

    public function updateBorrowRequestStatus($brid, $status) {
        $sql = "UPDATE borrow_request SET status = :status WHERE id = :id";
        $query = $this->connect()->prepare($sql);
        $query->bindParam(":status", $status);
        $query->bindParam(":id", $brid);
        return $query->execute();
    }

    public function viewUserBorrowRequests($user_id) {
        $sql = "SELECT br.*, a.name FROM borrow_request br JOIN apparatus a ON br.apparatus_id = a.id WHERE br.user_id = :user_id ORDER BY br.borrow_date DESC";
        $query = $this->connect()->prepare($sql);
        $query->bindParam(":user_id", $user_id);
        
        if ($query->execute()) {
            return $query->fetchAll();
        } else {
            return null;
        }
    }

    public function checkAvailability($apparatus_id, $borrow_date, $return_date, $requested_quantity, $exclude_id = null) {
        // Get total apparatus quantity
        $apparatusSql = "SELECT quantity FROM apparatus WHERE id = :apparatus_id";
        $apparatusQuery = $this->connect()->prepare($apparatusSql);
        $apparatusQuery->bindParam(":apparatus_id", $apparatus_id);
        $apparatusQuery->execute();
        $apparatus = $apparatusQuery->fetch();
        
        if (!$apparatus) {
            return ['available' => false, 'message' => 'Equipment not found'];
        }
        
        $total_quantity = $apparatus['quantity'];
        
        // Check overlapping approved requests
        $sql = "SELECT SUM(quantity) as reserved_quantity 
                FROM borrow_request 
                WHERE apparatus_id = :apparatus_id 
                AND status = 'approved' 
                AND (
                    (borrow_date <= :return_date AND return_date >= :borrow_date)
                )";
        
        if ($exclude_id) {
            $sql .= " AND id != :exclude_id";
        }
        
        $query = $this->connect()->prepare($sql);
        $query->bindParam(":apparatus_id", $apparatus_id);
        $query->bindParam(":borrow_date", $borrow_date);
        $query->bindParam(":return_date", $return_date);
        
        if ($exclude_id) {
            $query->bindParam(":exclude_id", $exclude_id);
        }
        
        $query->execute();
        $result = $query->fetch();
        
        $reserved_quantity = $result['reserved_quantity'] ?? 0;
        $available_quantity = $total_quantity - $reserved_quantity;
        
        if ($available_quantity >= $requested_quantity) {
            return [
                'available' => true, 
                'available_quantity' => $available_quantity,
                'total_quantity' => $total_quantity,
                'reserved_quantity' => $reserved_quantity
            ];
        } else {
            return [
                'available' => false, 
                'available_quantity' => $available_quantity,
                'total_quantity' => $total_quantity,
                'reserved_quantity' => $reserved_quantity,
                'message' => "Only {$available_quantity} unit(s) available for these dates. {$reserved_quantity} already reserved."
            ];
        }
    }

    public function sendStatusNotification(array $borrow_request, string $status) {
        if (empty($borrow_request['email'])) {
            error_log('Borrow request notification skipped: missing student email.');
            return false;
        }

        require_once __DIR__ . '/../vendor/autoload.php';
        require_once __DIR__ . '/../config/email_config.php';

        $mail = new PHPMailer(true);

        try {
            $mail->isSMTP();
            $mail->Host = SMTP_HOST;
            $mail->SMTPAuth = true;
            $mail->Username = SMTP_USERNAME;
            $mail->Password = SMTP_PASSWORD;
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = SMTP_PORT;
            $mail->Timeout = SMTP_TIMEOUT;

            $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
            $mail->addAddress($borrow_request['email'], $borrow_request['username']);

            if (!empty(SMTP_REPLY_TO_EMAIL)) {
                $mail->addReplyTo(SMTP_REPLY_TO_EMAIL, SMTP_REPLY_TO_NAME);
            }

            $statusLabel = ucfirst($status);
            $mail->Subject = "Borrow Request {$statusLabel} - CSM Laboratory";
            $mail->isHTML(true);
            $mail->Body = $this->buildStatusEmailBody($borrow_request, $statusLabel);
            $mail->AltBody = $this->buildStatusEmailText($borrow_request, $statusLabel);

            $mail->send();
            return true;
        } catch (Exception $e) {
            error_log("Failed to send status notification: {$mail->ErrorInfo}");
            return false;
        }
    }

    private function buildStatusEmailBody(array $request, string $statusLabel) {
        $apparatus = htmlspecialchars($request['name']);
        $borrowDate = htmlspecialchars(date('F j, Y', strtotime($request['borrow_date'])));
        $returnDate = htmlspecialchars(date('F j, Y', strtotime($request['return_date'])));
        $quantity = htmlspecialchars($request['quantity']);
        $purpose = htmlspecialchars($request['purpose']);

        $decisionNote = ($statusLabel === 'Approved')
            ? 'Please review the pickup instructions with the laboratory technician before collecting the apparatus.'
            : 'Feel free to submit a new request with adjusted dates or quantities if needed.';

        return "<html><body style='font-family:Arial,sans-serif;background-color:#f4f6f8;padding:20px;'>"
            . "<div style='max-width:600px;margin:0 auto;background:#ffffff;border-radius:12px;padding:30px;box-shadow:0 10px 25px rgba(12,21,55,0.08);'>"
            . "<h2 style='color:#0d6efd;margin-top:0;'>Your Borrow Request has been {$statusLabel}</h2>"
            . "<p>Hello {$request['username']},</p>"
            . "<p>Your request for the apparatus below has been <strong>{$statusLabel}</strong> by the laboratory administrator.</p>"
            . "<table style='width:100%;border-collapse:collapse;margin:20px 0;'>"
            . "<tr><td style='padding:8px;border-bottom:1px solid #e9ecef;'>Apparatus</td><td style='padding:8px;border-bottom:1px solid #e9ecef;'><strong>{$apparatus}</strong></td></tr>"
            . "<tr><td style='padding:8px;border-bottom:1px solid #e9ecef;'>Quantity</td><td style='padding:8px;border-bottom:1px solid #e9ecef;'>{$quantity}</td></tr>"
            . "<tr><td style='padding:8px;border-bottom:1px solid #e9ecef;'>Borrow Date</td><td style='padding:8px;border-bottom:1px solid #e9ecef;'>{$borrowDate}</td></tr>"
            . "<tr><td style='padding:8px;border-bottom:1px solid #e9ecef;'>Return Date</td><td style='padding:8px;border-bottom:1px solid #e9ecef;'>{$returnDate}</td></tr>"
            . "<tr><td style='padding:8px;'>Purpose</td><td style='padding:8px;'>{$purpose}</td></tr>"
            . "</table>"
            . "<p>{$decisionNote}</p>"
            . "<p style='margin-top:30px;color:#6c757d;font-size:12px;'>This is an automated message from the CSM Laboratory Apparatus Borrowing System. Please do not reply directly to this email.</p>"
            . "</div></body></html>";
    }

    private function buildStatusEmailText(array $request, string $statusLabel) {
        $lines = [
            "Hello {$request['username']},",
            "Your borrow request has been {$statusLabel}.",
            "Apparatus: {$request['name']}",
            "Quantity: {$request['quantity']}",
            "Borrow Date: {$request['borrow_date']}",
            "Return Date: {$request['return_date']}",
            "Purpose: {$request['purpose']}",
        ];

        $lines[] = ($statusLabel === 'Approved')
            ? 'Please coordinate with the laboratory technician for pickup instructions.'
            : 'You may submit another request with different details if necessary.';

        $lines[] = '— CSM Laboratory Apparatus Borrowing System';

        return implode("\n", $lines);
    }

}

?>