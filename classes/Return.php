<?php

require_once "../database.php";

class ReturnRecord extends Database {

    public $id = "";
    public $borrow_request_id = "";
    public $return_date = "";
    public $condition = "";
    public $penalty_amount = "";
    public $remarks = "";

    public function addReturn() {
        $sql = "INSERT INTO return_record (borrow_request_id, return_date, `condition`, penalty_amount, remarks) VALUES (:borrow_request_id, :return_date, :condition, :penalty_amount, :remarks)";
        $query = $this->connect()->prepare($sql);
        $query->bindParam(":borrow_request_id", $this->borrow_request_id);
        $query->bindParam(":return_date", $this->return_date);
        $query->bindParam(":condition", $this->condition);
        $query->bindParam(":penalty_amount", $this->penalty_amount);
        $query->bindParam(":remarks", $this->remarks);
        return $query->execute();
    }

    public function viewReturns() {
        $sql = "SELECT rr.*, br.user_id, br.apparatus_id, br.quantity, br.borrow_date, br.return_date as expected_return, br.full_name, br.course_year, u.username, a.name FROM return_record rr JOIN borrow_request br ON rr.borrow_request_id = br.id JOIN user u ON br.user_id = u.id JOIN apparatus a ON br.apparatus_id = a.id ORDER BY rr.return_date DESC";
        $query = $this->connect()->prepare($sql);
        
        if ($query->execute()) {
            return $query->fetchAll();
        } else {
            return null;
        }
    }

    public function fetchReturn($rid) {
        $sql = "SELECT rr.*, br.user_id, br.apparatus_id, br.quantity, br.borrow_date, br.return_date as expected_return, br.full_name, br.course_year, u.username, u.email, a.name FROM return_record rr JOIN borrow_request br ON rr.borrow_request_id = br.id JOIN user u ON br.user_id = u.id JOIN apparatus a ON br.apparatus_id = a.id WHERE rr.id = :id";
        $query = $this->connect()->prepare($sql);
        $query->bindParam(":id", $rid);
        
        if ($query->execute()) {
            return $query->fetch();
        } else {
            return null;
        }
    }

    public function viewUserReturns($user_id) {
        $sql = "SELECT rr.*, br.user_id, br.apparatus_id, br.quantity, br.borrow_date, br.return_date as expected_return, br.full_name, br.course_year, u.username, a.name FROM return_record rr JOIN borrow_request br ON rr.borrow_request_id = br.id JOIN user u ON br.user_id = u.id JOIN apparatus a ON br.apparatus_id = a.id WHERE br.user_id = :user_id ORDER BY rr.return_date DESC";
        $query = $this->connect()->prepare($sql);
        $query->bindParam(":user_id", $user_id);
        
        if ($query->execute()) {
            return $query->fetchAll();
        } else {
            return null;
        }
    }

}