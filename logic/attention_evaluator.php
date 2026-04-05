<?php
// ==========================================
// attention_evaluator.php (IMPROVED VERSION)
// Computes attention scores after session end
// ==========================================

function evaluateAttentionScores($session_id, $class_id, $conn)
{
    // Start transaction for data consistency
    $conn->begin_transaction();
    
    try {
        /* ==============================
           0. VALIDATE SESSION EXISTS
           ============================== */
        $validateSession = $conn->prepare("
            SELECT session_id 
            FROM class_sessions 
            WHERE session_id = ? AND class_id = ? AND status = 'ENDED'
        ");
        $validateSession->bind_param("ii", $session_id, $class_id);
        $validateSession->execute();
        
        if ($validateSession->get_result()->num_rows === 0) {
            throw new Exception("Invalid or active session");
        }
        
        /* ==============================
           0.1 CHECK IF ALREADY EVALUATED
           ============================== */
        $checkEvaluated = $conn->prepare("
            SELECT COUNT(*) as count
            FROM attention_scores
            WHERE session_id = ?
        ");
        $checkEvaluated->bind_param("i", $session_id);
        $checkEvaluated->execute();
        $existingScores = $checkEvaluated->get_result()->fetch_assoc()['count'];
        
        if ($existingScores > 0) {
            throw new Exception("Session already evaluated");
        }

        /* ==============================
           1. GET TOTAL QUESTIONS FOR THIS SESSION
           ============================== */
        $qTotal = $conn->prepare("
            SELECT COUNT(*) AS total
            FROM mcq_questions
            WHERE class_id = ? 
            AND (session_id = ? OR session_id IS NULL)
        ");
        $qTotal->bind_param("ii", $class_id, $session_id);
        $qTotal->execute();
        $totalQuestions = $qTotal->get_result()->fetch_assoc()['total'];

        if ($totalQuestions == 0) {
            throw new Exception("No questions found for this session");
        }

        /* ==============================
           2. GET ALL STUDENTS IN CLASS
           ============================== */
        $students = $conn->prepare("
            SELECT user_id
            FROM class_participants
            WHERE class_id = ?
        ");
        $students->bind_param("i", $class_id);
        $students->execute();
        $studentResult = $students->get_result();
        
        $studentsProcessed = 0;

        /* ==============================
           3. PROCESS EACH STUDENT
           ============================== */
        while ($student = $studentResult->fetch_assoc()) {

            $user_id = $student['user_id'];

            /* Count answered questions for THIS session */
            $answeredStmt = $conn->prepare("
                SELECT COUNT(*) AS answered
                FROM mcq_responses
                WHERE session_id = ?
                  AND user_id = ?
                  AND answered = 1
            ");
            $answeredStmt->bind_param("ii", $session_id, $user_id);
            $answeredStmt->execute();
            $answered = $answeredStmt->get_result()->fetch_assoc()['answered'];

            /* Compute attention score */
            $score = round(($answered / $totalQuestions) * 100, 2);

            /* Determine attention level */
            if ($score >= 80) {
                $level = 'High';
            } elseif ($score >= 50) {
                $level = 'Medium';
            } else {
                $level = 'Low';
            }

            /* ==============================
               4. SAVE ATTENTION SCORE
               ============================== */
            $insert = $conn->prepare("
                INSERT INTO attention_scores (
                    user_id,
                    class_id,
                    session_id,
                    score,
                    level,
                    computed_at
                ) VALUES (?, ?, ?, ?, ?, NOW())
            ");
            $insert->bind_param(
                "iiids",
                $user_id,
                $class_id,
                $session_id,
                $score,
                $level
            );

            if (!$insert->execute()) {
                throw new Exception("Failed to save score for user $user_id: " . $insert->error);
            }
            
            $studentsProcessed++;
        }
        
        // Commit transaction
        $conn->commit();
        
        return [
            'success' => true,
            'students_evaluated' => $studentsProcessed,
            'total_questions' => $totalQuestions
        ];
        
    } catch (Exception $e) {
        // Rollback on any error
        $conn->rollback();
        
        return [
            'success' => false,
            'error' => $e->getMessage()
        ];
    }
}

/* ==============================
   USAGE EXAMPLE
   ============================== */
// After ending a session:
// $result = evaluateAttentionScores($session_id, $class_id, $conn);
// if ($result['success']) {
//     echo "Evaluated {$result['students_evaluated']} students";
// } else {
//     echo "Error: {$result['error']}";
// }
