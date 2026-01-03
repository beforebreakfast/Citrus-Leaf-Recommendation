<?php
require_once "expert_system.php";

/**
 * ถามแบบ choice (radio/select)
 */
function askChoice(string $question, array $choices): array {
    while (true) {
        echo "\n" . $question . "\n";
        foreach ($choices as $i => $c) {
            echo ($i + 1) . ". " . $c["choice_label"] . "\n";
        }

        $input = trim(readline("เลือกหมายเลข: "));
        if (is_numeric($input)) {
            $idx = intval($input);
            if ($idx >= 1 && $idx <= count($choices)) {
                return $choices[$idx - 1];
            }
        }
        echo "⚠️ กรุณาเลือกหมายเลขให้ถูกต้อง\n";
    }
}

/**
 * ถามแบบกรอก (numeric/text)
 */
function askInput(string $question, string $type = "text"): string {
    while (true) {
        if ($type === "numeric") {
            $input = trim(readline($question . " (กรอกตัวเลข): "));
            if (is_numeric($input)) return $input;
            echo "⚠️ กรุณากรอกเป็นตัวเลข\n";
        } else {
            $input = trim(readline($question . " (กรอกคำตอบ): "));
            if ($input !== "") return $input;
            echo "⚠️ กรุณากรอกคำตอบ\n";
        }
    }
}

$engine = new ExpertSystem();
$kb = $engine->kb();

echo "==============================\n";
echo "🍊 Citrus Expert System (PHP)\n";
echo "==============================\n";

$diseases = $kb->getAllDiseases();
foreach ($diseases as $i => $d) {
    echo ($i + 1) . ". {$d['disease_th']} ({$d['disease_en']})\n";
}

$diseaseChoice = intval(readline("เลือกโรค: "));
if ($diseaseChoice < 1 || $diseaseChoice > count($diseases)) die("❌ เลือกไม่ถูกต้อง\n");

$selected = $diseases[$diseaseChoice - 1];
$disease_id = intval($selected["disease_id"]);

echo "\n✅ โรคที่เลือก: {$selected['disease_th']}\n";


// =====================================================
// ✅ 1) COMMON QUESTIONS (ถามทุกโรคก่อน)
// =====================================================
echo "\n==============================\n";
echo "🟦 COMMON QUESTIONS (ถามทุกโรค)\n";
echo "==============================\n";

$commonQuestions = $kb->getCommonQuestions();
$currentGroup = null;

foreach ($commonQuestions as $q) {
    if ($currentGroup !== $q["group_name"]) {
        $currentGroup = $q["group_name"];
        echo "\n--- {$currentGroup} ---\n";
    }

    $choices = $kb->getQuestionChoices(intval($q["question_id"]));

    if ($choices && count($choices) > 0) {
        // ✅ มี choices -> ให้เลือก
        $selectedChoice = askChoice($q["question_text"], $choices);

        $engine->addFactCommon(
            intval($q["question_id"]),
            intval($selectedChoice["choice_id"]),
            $q["question_text"],
            $selectedChoice["choice_label"]
        );

    } else {
        // ✅ ไม่มี choices -> ให้กรอก
        $type = ($q["question_type"] === "numeric") ? "numeric" : "text";
        $input = askInput($q["question_text"], $type);

        $engine->addFactCommon(
            intval($q["question_id"]),
            0, // choice_id=0 => score = 0
            $q["question_text"],
            $input
        );
    }
}


// =====================================================
// ✅ 2) DISEASE-SPECIFIC QUESTIONS
// =====================================================
echo "\n==============================\n";
echo "🟧 DISEASE-SPECIFIC QUESTIONS\n";
echo "==============================\n";

$questions = $kb->getDiseaseQuestions($disease_id);
if (!$questions) die("❌ โรคนี้ไม่มีคำถามใน disease_questions\n");

foreach ($questions as $q) {
    $choices = $kb->getQuestionChoices(intval($q["question_id"]));

    if ($choices && count($choices) > 0) {
        // ✅ มี choices -> ให้เลือก
        $selectedChoice = askChoice($q["question_text"], $choices);

        $engine->addFactSpecific(
            intval($q["disease_question_id"]),
            intval($q["question_id"]),
            intval($selectedChoice["choice_id"]),
            $q["question_text"],
            $selectedChoice["choice_label"]
        );

    } else {
        // ✅ ไม่มี choices -> ให้กรอก (ถ้ามีในอนาคต)
        $type = ($q["question_type"] === "numeric") ? "numeric" : "text";
        $input = askInput($q["question_text"], $type);

        $engine->addFactSpecific(
            intval($q["disease_question_id"]),
            intval($q["question_id"]),
            0,
            $q["question_text"],
            $input
        );
    }
}


// =====================================================
// ✅ 3) RUN ENGINE
// =====================================================
$result = $engine->run($disease_id);


// =====================================================
// ✅ 4) OUTPUT RESULT
// =====================================================
echo "\n==============================\n";
echo "📌 ผลการประเมิน: {$selected['disease_th']}\n";
echo "📊 คะแนนรวม: {$result['total_score']}\n";
echo "⚠️ ระดับความเสี่ยง: {$result['risk_level']}\n";

if ($result["days"] !== null && $result["times"] !== null) {
    echo "📅 แนะนำทำซ้ำ: {$result['times']} ครั้ง ใน {$result['days']} วัน\n";
}

echo "\n💡 คำแนะนำ:\n{$result['advice']}\n";

echo "\n📋 สรุปคำตอบ:\n";
foreach ($result["facts"] as $f) {
    echo "- {$f['question_text']} → {$f['choice_label']} (คะแนน {$f['score']})\n";
}
echo "==============================\n";
