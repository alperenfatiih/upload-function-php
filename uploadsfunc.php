<?php
function uploadFileAbsolute(
    $fileInput,
    string $absoluteTargetDir,  
    string $relativeDBPath,    
    array $allowedTypes,
    int $maxSizeMB,
    bool $rename,
    int $maxFiles
) {
    $result = [];
    

   
    // --- 1️⃣ Klasör kontrolü ---
    if (!is_dir($absoluteTargetDir) && !mkdir($absoluteTargetDir, 0755, true)) {
    return [['success' => false, 'error' => 'Hedef dizin oluşturulamadı.']];
}
if (!is_writable($absoluteTargetDir)) {
    return [['success' => false, 'error' => 'Hedef dizin yazılabilir değil.']];
}
    if (!is_dir($absoluteTargetDir)) {
        mkdir($absoluteTargetDir, 0755, true);
    }

    
if (!isset($fileInput['name'], $fileInput['tmp_name'], $fileInput['error'], $fileInput['size'])) {
        return [['success' => false, 'error' => 'Geçersiz dosya verisi.']];
    }

    // 3️⃣ Çoklu dosya desteği ve dosya sayısı kontrolü
    $isMultiple = is_array($fileInput['name']);
    $count = $isMultiple ? count($fileInput['name']) : 1;
    if ($count > $maxFiles) {
        return [['success' => false, 'error' => "Maksimum $maxFiles dosya yüklenebilir."]];
    }

    for ($i = 0; $i < $count; $i++) {
        $name = $isMultiple ? $fileInput['name'][$i] : $fileInput['name'];
        $tmp = $isMultiple ? $fileInput['tmp_name'][$i] : $fileInput['tmp_name'];
        $error = $isMultiple ? $fileInput['error'][$i] : $fileInput['error'];
        $size = $isMultiple ? $fileInput['size'][$i] : $fileInput['size'];

        if ($error !== UPLOAD_ERR_OK) {
            $result[] = ['success' => false, 'error' => 'Dosya yüklenirken bir hata oluştu.'];
            error_log("Dosya yükleme hatası: $error, Dosya: $name");
            continue;
        }

        $maxBytes = $maxSizeMB * 1024 * 1024;
        if ($size > $maxBytes) {
            $result[] = ['success' => false, 'error' => "Dosya boyutu {$maxSizeMB}MB limitini aşıyor."];
            continue;
        }


        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if (!in_array($ext, $allowedTypes)) {
            $result[] = ['success' => false, 'error' => "İzin verilmeyen dosya türü: $ext"];
            continue;
        }

            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $tmp);
            finfo_close($finfo);

            $allowedMimes = [
                'jpg' => 'image/jpeg',
                'jpeg' => 'image/jpeg',
                'png' => 'image/png',
                'pdf' => 'application/pdf'
            ];

if (!in_array($mime, $allowedMimes) || !array_key_exists($ext, $allowedMimes)) {
    $result[] = ['success' => false, 'error' => "Geçersiz dosya türü: $ext"];
    continue;
}

if (in_array($ext, ['jpg', 'jpeg', 'png']) && !getimagesize($tmp)) {
    $result[] = ['success' => false, 'error' => 'Geçersiz resim dosyası.'];
    continue;
}


        $safeName = preg_replace('/[^a-zA-Z0-9_\.-]/', '_', basename($name));
        if ($rename|| strpos($safeName, '..') !== false || strpos($safeName, '.') === 0) {
            $safeName = uniqid('file_', true) . '.' . $ext;
        }

        $absolutePath = rtrim($absoluteTargetDir, '/') . '/' . $safeName;
            // 8️⃣ Dosya varlığı kontrolü
        if (file_exists($absolutePath)) {
            $safeName = uniqid('file_', true) . '_' . time() . '.' . $ext;
            $absolutePath = rtrim($absoluteTargetDir, '/') . '/' . $safeName;
        }
        if (!is_uploaded_file($tmp)) {
            $result[] = ['success' => false, 'error' => 'Geçersiz yükleme isteği.'];
            continue;
        }

        if (move_uploaded_file($tmp, $absolutePath)) {
            $relativePath = rtrim($relativeDBPath, '/') . '/' . $safeName;

            $result[] = [
                'success' => true,
                'path' => $relativePath,  // DB’ye kaydedilecek
                'name' => $safeName,
                'sizeKB' => round($size / 1024, 2)
            ];
        } else {
            $result[] = ['success' => false, 'error' => 'Dosya taşınamadı.'];
        }
    }

    return $result;
}
?>
<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $root =  realpath(__DIR__ . '/../../');
    $absoluteDir = $root . '/uploads/products/';
    $relativeDir = 'uploads/products/';
    $allowedTypes = ['jpg', 'jpeg', 'png', 'pdf'];
    $upload = uploadFileAbsolute($_FILES['photo'], $absoluteDir, $relativeDir,$allowedTypes,3,true,2);

    echo "<pre>";
    print_r($upload);
    echo "</pre>";

    if ($upload[0]['success']) {
        $projectRoot = '/alperen-php/'; 
        
         $photob=$projectRoot .$upload[0]['path'] ;
        echo "<p style='color:green;'>Dosya başarıyla yüklendi!</p>";
        echo "<img src=$photob width='200'>";
        echo $photob;
    } else {
        echo "<p style='color:red;'>Hata: {$upload[0]['error']}</p>";
    }
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Çoklu Dosya Yükleme</title>
    <style>
        .preview-container {
            margin-top: 10px;
        }
        .preview-container img {
            max-width: 100px;
            margin: 5px;
        }
        .error {
            color: red;
        }
    </style>
</head>
<body>
    <form action="uploadsfunc.php" method="POST" enctype="multipart/form-data">
        <label for="photo">Dosyaları Seç (Maksimum 5 dosya, sadece JPG/PNG):</label><br>
        <input type="file" name="photo[]" id="photo" multiple accept=".jpg,.jpeg,.png" required>
        <div id="preview" class="preview-container"></div>
        <div id="error" class="error"></div>
        <button type="submit">Yükle</button>
    </form>

    <script>
        document.getElementById('photo').addEventListener('change', function(event) {
            const files = event.target.files;
            const preview = document.getElementById('preview');
            const error = document.getElementById('error');
            const maxFiles = 5;
            const allowedTypes = ['image/jpeg', 'image/png'];

            // Hata mesajını sıfırla
            error.textContent = '';
            preview.innerHTML = '';

            // Dosya sayısı kontrolü
            if (files.length > maxFiles) {
                error.textContent = `En fazla ${maxFiles} dosya seçebilirsiniz!`;
                this.value = ''; // Dosya seçimini sıfırla
                return;
            }

            // Dosya türü kontrolü
            for (let i = 0; i < files.length; i++) {
                if (!allowedTypes.includes(files[i].type)) {
                    error.textContent = `Sadece JPG ve PNG dosyalarına izin veriliyor!`;
                    this.value = ''; // Dosya seçimini sıfırla
                    preview.innerHTML = '';
                    return;
                }
            }

            // Dosya önizlemesi
            for (let i = 0; i < files.length; i++) {
                const file = files[i];
                if (file.type.startsWith('image/')) {
                    const img = document.createElement('img');
                    img.src = URL.createObjectURL(file);
                    img.alt = file.name;
                    preview.appendChild(img);
                }
            }
        });
    </script>
</body>
</html>






