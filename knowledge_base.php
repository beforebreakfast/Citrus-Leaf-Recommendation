<?php
require_once "db_config.php";

class KnowledgeBase {
    private PDO $pdo;

    public function __construct() {
        $this->pdo = get_connection();
    }

    // ✅ diseases
    public function getAllDiseases(): array {
        $stmt = $this->pdo->query("
            SELECT disease_id, disease_th, disease_en, description, causes, symptom, image_url
            FROM diseases
            ORDER BY disease_id ASC
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ✅ disease_questions join questions
    public function getDiseaseQuestions(int $disease_id): array {
        $sql = "
            SELECT dq.disease_question_id,
                   q.question_id,
                   q.question_text,
                   q.question_type,
                   dq.sort_order
            FROM disease_questions dq
            JOIN questions q ON dq.question_id = q.question_id
            WHERE dq.disease_id = ?
            ORDER BY dq.sort_order ASC
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$disease_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ✅ choices ของคำถาม
    public function getQuestionChoices(int $question_id): array {
        $sql = "
            SELECT choice_id, choice_label, choice_value
            FROM choices
            WHERE question_id = ?
            ORDER BY sort_order ASC, choice_id ASC
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$question_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ✅ scores: ใช้ disease_question_id + choice_id
    public function getScore(int $disease_question_id, int $choice_id): int {
        $sql = "
            SELECT score_value
            FROM scores
            WHERE disease_question_id = ?
              AND choice_id = ?
            LIMIT 1
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$disease_question_id, $choice_id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? intval($row["score_value"]) : 0;
    }

    // ✅ disease_risk_levels (จากรูป)
    public function getRiskLevel(int $disease_id, int $total_score): ?array {
        $sql = "
            SELECT risk_level_id, level_code, min_score, days, times
            FROM disease_risk_levels
            WHERE disease_id = ?
              AND min_score <= ?
            ORDER BY min_score DESC
            LIMIT 1
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$disease_id, $total_score]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    // ✅ treatments (จากรูป)
    public function getAdvice(int $risk_level_id): string {
        $sql = "
            SELECT advice_text
            FROM treatments
            WHERE risk_level_id = ?
            ORDER BY created_at DESC
            LIMIT 1
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$risk_level_id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? $row["advice_text"] : "ยังไม่มีคำแนะนำสำหรับระดับนี้";
    }

    // ✅ common questions (ถามทุกโรค)
    public function getCommonQuestions(): array {
        $sql = "
            SELECT g.group_id, g.group_name,
                   q.question_id, q.question_text, q.question_type,
                   gq.sort_order
            FROM question_groups g
            JOIN group_questions gq ON gq.group_id = g.group_id
            JOIN questions q ON q.question_id = gq.question_id
            WHERE g.group_type = 'common'
            ORDER BY g.group_id ASC, gq.sort_order ASC
        ";
        $stmt = $this->pdo->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ✅ common_scores: ใช้ question_id + choice_id
    public function getCommonScore(int $question_id, int $choice_id): int {
        $sql = "
            SELECT score_value
            FROM common_scores
            WHERE question_id = ?
              AND choice_id = ?
            LIMIT 1
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$question_id, $choice_id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? intval($row['score_value']) : 0;
    }

}
