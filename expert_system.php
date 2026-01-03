<?php
require_once "knowledge_base.php";

class ExpertSystem {
    private KnowledgeBase $kb;
    private array $facts = [];
    private int $totalScore = 0;

    public function __construct() {
        $this->kb = new KnowledgeBase();
    }

    public function kb(): KnowledgeBase {
        return $this->kb;
    }

    // (เก็บไว้เผื่อโค้ดเก่าเรียก) ✅
    public function addFact(int $disease_question_id, int $choice_id, string $question_text, string $choice_label): void {
        $this->facts[] = [
            "type" => "specific",
            "disease_question_id" => $disease_question_id,
            "choice_id" => $choice_id,
            "question_text" => $question_text,
            "choice_label" => $choice_label
        ];
    }

    // ✅ Add common fact (คำถามรวม)
    public function addFactCommon(int $question_id, int $choice_id, string $question_text, string $choice_label): void {
        $this->facts[] = [
            "type" => "common",
            "question_id" => $question_id,
            "choice_id" => $choice_id,
            "question_text" => $question_text,
            "choice_label" => $choice_label
        ];
    }

    // ✅ Add disease-specific fact (คำถามเฉพาะโรค)
    public function addFactSpecific(int $disease_question_id, int $question_id, int $choice_id, string $question_text, string $choice_label): void {
        $this->facts[] = [
            "type" => "specific",
            "disease_question_id" => $disease_question_id,
            "question_id" => $question_id,
            "choice_id" => $choice_id,
            "question_text" => $question_text,
            "choice_label" => $choice_label
        ];
    }

    // ✅ Run inference
    public function run(int $disease_id): array {
        $this->totalScore = 0;

        foreach ($this->facts as &$f) {
            $score = 0;

            // ✅ ถ้า choice_id = 0 (กรอกเอง) => คะแนน 0
            if (!isset($f["choice_id"]) || intval($f["choice_id"]) <= 0) {
                $score = 0;

            } else {
                // ✅ แยกคำนวณคะแนนตาม type
                if (isset($f["type"]) && $f["type"] === "common") {
                    // common score
                    $score = $this->kb->getCommonScore(intval($f["question_id"]), intval($f["choice_id"]));
                } else {
                    // specific score
                    $score = $this->kb->getScore(intval($f["disease_question_id"]), intval($f["choice_id"]));
                }
            }

            $f["score"] = $score;
            $this->totalScore += $score;
        }

        // ✅ หา risk level
        $risk = $this->kb->getRiskLevel($disease_id, $this->totalScore);

        if (!$risk) {
            return [
                "facts" => $this->facts,
                "total_score" => $this->totalScore,
                "risk_level" => "UNKNOWN",
                "days" => null,
                "times" => null,
                "advice" => "ไม่พบระดับความเสี่ยงที่ตรงกับคะแนนรวม"
            ];
        }

        // ✅ ดึงคำแนะนำจาก treatments
        $advice = $this->kb->getAdvice(intval($risk["risk_level_id"]));

        return [
            "facts" => $this->facts,
            "total_score" => $this->totalScore,
            "risk_level" => $risk["level_code"],
            "days" => $risk["days"],
            "times" => $risk["times"],
            "advice" => $advice
        ];
    }
}
