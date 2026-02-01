<?php
require 'config.php';
if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    exit('Unauthorized');
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['file'])) {
    $file = $_FILES['file'];
    $temp_path = $file['tmp_name'];
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);

    if (in_array(strtolower($ext), ['jpg', 'jpeg', 'png'])) {
        $output_file = sys_get_temp_dir() . '/' . uniqid() . '_ocr';
        $tesseract_path = __DIR__ . '/Tesseract-OCR/tesseract.exe';
        $command = "\"$tesseract_path\" \"$temp_path\" \"$output_file\" -l ara+eng";
        exec($command, $output, $return_var);
        $extracted_text = '';
        if ($return_var == 0 && file_exists($output_file . '.txt')) {
            $extracted_text = file_get_contents($output_file . '.txt');
            unlink($output_file . '.txt');
        } else {
            // Log error
            error_log("Tesseract failed: return_var=$return_var, output=" . implode("\n", $output));
        }

        // Clean the extracted text
        $extracted_text = preg_replace('/[^\p{Arabic}\p{L}\p{N}\s\/\-\.\,\(\)\:]/u', ' ', $extracted_text);
        $extracted_text = preg_replace('/\s+/', ' ', $extracted_text);
        $extracted_text = trim($extracted_text);

        $auto_title = '';
        $auto_doc_num = '';
        $auto_category = '';
        $auto_date = '';
        $auto_description = '';

        // Extract title
        if (preg_match('/عنوان[^\n\r]*[\n\r\s]*([^\n\r]+)/u', $extracted_text, $matches)) {
            $auto_title = trim($matches[1]);
        } elseif (preg_match('/^([^\n\r]{1,100})/u', $extracted_text, $matches)) {
            $auto_title = trim($matches[1]);
        }

        // More specific regex for document number (avoid dates)
        // ... (previous code for cleaning $extracted_text)

        $auto_doc_num = '';
        
        // 1. Prioritize finding the number after "العدد" or "رقم"
        // This regex looks for "العدد" OR "رقم", followed by optional spaces, colons, or dots,
        // and then captures the sequence of numbers, slashes, or dashes.
        if (preg_match('/(?:العدد|رقم)[\s:.]*([0-9\/\-]+)/u', $extracted_text, $matches)) {
            $auto_doc_num = trim($matches[1]);
        } 
        // 2. Fallback: Look for a standalone long number (7+ digits) if the specific pattern fails.
        // We removed the pattern looking for (XXXX/X) to avoid picking up references in the text body.
        elseif (preg_match('/(\d{7,})/', $extracted_text, $matches)) {
            $candidate = trim($matches[1]);
            // Make sure it's not a date pattern (avoid YYYY/MM/DD)
            if (!preg_match('/^\d{4}[\/\-]\d{1,2}[\/\-]\d{1,2}$/', $candidate)) {
                $auto_doc_num = $candidate;
            }
        }

        // ... (rest of the script for date extraction, etc.)
        // Category auto-detection removed as requested
        $auto_category = '';

        // Extract date
        if (preg_match('/تاريخ[^\n\r]*[\n\r\s]*([^\n\r]+)/u', $extracted_text, $matches)) {
            $auto_date = trim($matches[1]);
            // Convert to YYYY-MM-DD if in DD/MM/YYYY
            if (preg_match('/(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})/', $auto_date, $date_matches)) {
                $auto_date = sprintf('%04d-%02d-%02d', $date_matches[3], $date_matches[2], $date_matches[1]);
            }
        } elseif (preg_match('/(\d{4}[\/\-]\d{1,2}[\/\-]\d{1,2})/', $extracted_text, $matches)) {
            $auto_date = trim($matches[1]);
            $auto_date = str_replace('/', '-', $auto_date);
        } elseif (preg_match('/(\d{1,2}[\/\-]\d{1,2}[\/\-]\d{4})/', $extracted_text, $matches)) {
            $date_str = trim($matches[1]);
            if (preg_match('/(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})/', $date_str, $date_matches)) {
                $auto_date = sprintf('%04d-%02d-%02d', $date_matches[3], $date_matches[2], $date_matches[1]);
            }
        }

        // Description as the full extracted text
        $auto_description = trim($extracted_text);

        header('Content-Type: application/json');
        echo json_encode([
            'title' => $auto_title,
            'document_number' => $auto_doc_num,
            'category' => $auto_category,
            'document_date' => $auto_date,
            'description' => $auto_description,
            'extracted_text' => $extracted_text
        ]);
    } else {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid file type']);
    }
} else {
    http_response_code(400);
    echo json_encode(['error' => 'No file uploaded']);
}
?>