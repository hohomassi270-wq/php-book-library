<?php

session_start();


$book_categories = ["Fiction", "Non-Fiction", "Science", "History", "Biography", "Technology"];

if (!isset($_SESSION['my_library'])) {
    $_SESSION['my_library'] = [
        ["id" => 1, "title" => "Clean Code", "author" => "Robert Martin", "genre" => "Technology", "year" => 2008, "pages" => 464],
        ["id" => 2, "title" => "The Hobbit", "author" => "J.R.R. Tolkien", "genre" => "Fiction", "year" => 1937, "pages" => 310],
        ["id" => 3, "title" => "Sapiens", "author" => "Yuval Noah", "genre" => "History", "year" => 2011, "pages" => 443],
    ];
}

$input_errors = [];
$form_values = ['id' => '', 'title' => '', 'author' => '', 'genre' => '', 'year' => '', 'pages' => ''];

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['form_action']) && $_POST['form_action'] === 'delete_book') {
    $target_id = $_POST['book_id'];
    $_SESSION['my_library'] = array_values(array_filter($_SESSION['my_library'], function($item) use ($target_id) {
        return $item['id'] != $target_id;
    }));
    $_SESSION["msg_success"] = "تم حذف الكتاب من المكتبة.";
    header("Location: index.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['form_action']) && ($_POST['form_action'] === 'add_new' || $_POST['form_action'] === 'update_existing')) {
    
    foreach ($form_values as $key => $val) {
        if (isset($_POST[$key])) {
            $form_values[$key] = htmlspecialchars(trim($_POST[$key]));
        }
    }

    if (empty($form_values['title']) || strlen($form_values['title']) < 3 || strlen($form_values['title']) > 120) {
        $input_errors['title'] = "العنوان يجب أن يكون بين 3 و 120 حرفاً.";
    }
    
    $author_parts = explode(' ', $form_values['author']);
    if (empty($form_values['author']) || count($author_parts) < 2) {
        $input_errors['author'] = "يرجى كتابة الاسم الأول والأخير للمؤلف.";
    }

    if (!in_array($form_values['genre'], $book_categories)) {
        $input_errors['genre'] = "التصنيف المختار غير موجود.";
    }

    $this_year = (int)date("Y");
    if (empty($form_values['year']) || $form_values['year'] < 1000 || $form_values['year'] > $this_year) {
        $input_errors['year'] = "السنة غير منطقية (1000 - $this_year).";
    }

    if (empty($form_values['pages']) || $form_values['pages'] <= 0) {
        $input_errors['pages'] = "عدد الصفحات يجب أن يكون رقماً موجباً.";
    }

    if (empty($input_errors)) {
        if ($_POST['form_action'] === 'add_new') {
            $last_id = 0;
            foreach ($_SESSION['my_library'] as $b) {
                if ($b['id'] > $last_id) $last_id = $b['id'];
            }
            $form_values['id'] = $last_id + 1;
            $_SESSION['my_library'][] = $form_values;
            $_SESSION["msg_success"] = "تمت إضافة الكتاب الجديد!";
        } else {
            foreach ($_SESSION['my_library'] as &$b) {
                if ($b['id'] == $form_values['id']) {
                    $b = $form_values;
                    break;
                }
            }
            $_SESSION["msg_success"] = "تم تحديث بيانات الكتاب.";
        }
        
        header("Location: index.php"); 
        exit;
    }
}

if (isset($_GET['edit_book_id'])) {
    foreach ($_SESSION['my_library'] as $b) {
        if ($b['id'] == $_GET['edit_book_id']) {
            $form_values = $b;
            break;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>مشروع المكتبة - ويب 2</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fa; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .main-card { border-radius: 15px; border: none; }
    </style>
</head>
<body>

<div class="container py-5">
    <div class="text-center mb-5">
        <h1 class="display-5 fw-bold text-primary">نظام إدارة الكتب</h1>
        <p class="lead">التكليف الثاني - مادة ويب 2 (عملي)</p>
    </div>

    <?php if (isset($_SESSION['msg_success'])): ?>
        <div class="alert alert-success alert-dismissible fade show text-center" role="alert">
            <strong>تم!</strong> <?= $_SESSION['msg_success']; unset($_SESSION['msg_success']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card shadow main-card">
                <div class="card-body p-4">
                    <h4 class="mb-4 text-secondary">
                        <?= isset($_GET['edit_book_id']) ? 'تعديل البيانات' : 'إضافة كتاب جديد' ?>
                    </h4>
                    
                    <?php if (!empty($input_errors)): ?>
                        <div class="alert alert-danger py-2">تأكد من صحة البيانات المدخلة.</div>
                    <?php endif; ?>

                    <form method="POST">
                        <input type="hidden" name="form_action" value="<?= isset($_GET['edit_book_id']) ? 'update_existing' : 'add_new' ?>">
                        <input type="hidden" name="id" value="<?= $form_values['id'] ?>">

                        <div class="mb-3">
                            <label class="form-label">عنوان الكتاب</label>
                            <input type="text" name="title" class="form-control <?= isset($input_errors['title']) ? 'is-invalid' : '' ?>" value="<?= $form_values['title'] ?>">
                            <div class="invalid-feedback"><?= $input_errors['title'] ?? '' ?></div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">اسم المؤلف</label>
                            <input type="text" name="author" class="form-control <?= isset($input_errors['author']) ? 'is-invalid' : '' ?>" value="<?= $form_values['author'] ?>">
                            <div class="invalid-feedback"><?= $input_errors['author'] ?? '' ?></div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">تصنيف الكتاب</label>
                            <select name="genre" class="form-select <?= isset($input_errors['genre']) ? 'is-invalid' : '' ?>">
                                <option value="">اختر...</option>
                                <?php foreach ($book_categories as $cat): ?>
                                    <option value="<?= $cat ?>" <?= $form_values['genre'] == $cat ? 'selected' : '' ?>><?= $cat ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback"><?= $input_errors['genre'] ?? '' ?></div>
                        </div>

                        <div class="row">
                            <div class="col-6 mb-3">
                                <label class="form-label">السنة</label>
                                <input type="number" name="year" class="form-control <?= isset($input_errors['year']) ? 'is-invalid' : '' ?>" value="<?= $form_values['year'] ?>">
                                <div class="invalid-feedback"><?= $input_errors['year'] ?? '' ?></div>
                            </div>
                            <div class="col-6 mb-3">
                                <label class="form-label">الصفحات</label>
                                <input type="number" name="pages" class="form-control <?= isset($input_errors['pages']) ? 'is-invalid' : '' ?>" value="<?= $form_values['pages'] ?>">
                                <div class="invalid-feedback"><?= $input_errors['pages'] ?? '' ?></div>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 py-2 fw-bold">
                            <?= isset($_GET['edit_book_id']) ? 'حفظ التعديلات' : 'إضافة للمكتبة' ?>
                        </button>
                        <?php if (isset($_GET['edit_book_id'])): ?>
                            <a href="index.php" class="btn btn-outline-secondary w-100 mt-2">إلغاء التعديل</a>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card shadow main-card">
                <div class="card-body p-0">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="p-3">#</th>
                                <th class="p-3">العنوان</th>
                                <th class="p-3">المؤلف</th>
                                <th class="p-3">التصنيف</th>
                                <th class="p-3">السنة</th>
                                <th class="p-3 text-center">الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($_SESSION['my_library'] as $row): ?>
                                <tr>
                                    <td class="p-3 fw-bold text-muted"><?= $row['id'] ?></td>
                                    <td class="p-3"><?= htmlspecialchars($row['title']) ?></td>
                                    <td class="p-3"><?= htmlspecialchars($row['author']) ?></td>
                                    <td class="p-3"><span class="badge bg-info text-dark"><?= htmlspecialchars($row['genre']) ?></span></td>
                                    <td class="p-3"><?= $row['year'] ?></td>
                                    <td class="p-3 text-center">
                                        <a href="index.php?edit_book_id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-warning">تعديل</a>
                                        <button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#confirmDelete<?= $row['id'] ?>">حذف</button>

                                        <div class="modal fade" id="confirmDelete<?= $row['id'] ?>" tabindex="-1">
                                            <div class="modal-dialog modal-dialog-centered">
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title">تأكيد عملية الحذف</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <div class="modal-body text-start">
                                                        هل أنت متأكد من حذف كتاب <strong>"<?= htmlspecialchars($row['title']) ?>"</strong> نهائياً؟
                                                    </div>
                                                    <div class="modal-footer">
                                                        <form method="POST">
                                                            <input type="hidden" name="form_action" value="delete_book">
                                                            <input type="hidden" name="book_id" value="<?= $row['id'] ?>">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">تراجع</button>
                                                            <button type="submit" class="btn btn-danger">تأكيد الحذف</button>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>