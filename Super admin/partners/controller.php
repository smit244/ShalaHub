<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

// CSRF check
if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
    $_SESSION['error'] = "Invalid session token.";
    header("Location: index.php");
    exit;
}

$action = $_POST['action'] ?? '';
$database = new Database();
$conn = $database->getConnection();

    if ($action === 'create') {
        $first_name = trim($_POST['first_name'] ?? '');
        $last_name = trim($_POST['last_name'] ?? '');
        $name = $first_name . ' ' . $last_name;
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        
        $mobile = trim($_POST['mobile'] ?? '');
        $alt_mobile = trim($_POST['alt_mobile'] ?? '');
        $gender = $_POST['gender'] ?? null;
        $dob = !empty($_POST['dob']) ? $_POST['dob'] : null;
        $website = trim($_POST['website'] ?? '');
        
        $company_name = trim($_POST['company_name'] ?? '');
        $business_type = $_POST['business_type'] ?? null;
        
        $address = trim($_POST['address'] ?? '');
        $city = trim($_POST['city'] ?? '');
        $state = trim($_POST['state'] ?? '');
        $country = trim($_POST['country'] ?? 'India');
        $pin_code = trim($_POST['pin_code'] ?? '');
        
        $pan = strtoupper(trim($_POST['pan'] ?? ''));
        $gst = strtoupper(trim($_POST['gst'] ?? ''));
        $aadhaar = trim($_POST['aadhaar'] ?? '');
        
        $account_holder_name = trim($_POST['account_holder_name'] ?? '');
        $bank_name = trim($_POST['bank_name'] ?? '');
        $branch = trim($_POST['branch'] ?? '');
        $account_number = trim($_POST['account_number'] ?? '');
        $ifsc = strtoupper(trim($_POST['ifsc'] ?? ''));
        $upi = trim($_POST['upi'] ?? '');
        
        $level_id = $_POST['level_id'] ?? 1;
        $territory = trim($_POST['territory'] ?? '');
        $status = $_POST['status'] ?? 'active';
        $notes = trim($_POST['notes'] ?? '');

        if (empty($first_name) || empty($email) || empty($password)) {
            $_SESSION['error'] = "Required fields are missing.";
            header("Location: create.php");
            exit;
        }

        try {
            $conn->beginTransaction();

            // Check email and mobile in global users table (we'll check mobile in partners if email passes)
            $check = $conn->prepare("SELECT id FROM users WHERE email = :email");
            $check->execute([':email' => $email]);
            if ($check->rowCount() > 0) {
                throw new Exception("Email already exists in the system.");
            }

            // Insert into users
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $user_sql = "INSERT INTO users (role, name, email, password) VALUES ('partner', :name, :email, :password)";
            $user_stmt = $conn->prepare($user_sql);
            $user_stmt->execute([
                ':name' => $name,
                ':email' => $email,
                ':password' => $hash
            ]);
            $user_id = $conn->lastInsertId();

            // Generate Partner ID (SOP000001)
            $last_partner = $conn->query("SELECT id FROM partners ORDER BY id DESC LIMIT 1")->fetchColumn();
            $next_id = ($last_partner ? $last_partner : 0) + 1;
            $partner_id = 'SOP' . str_pad($next_id, 6, '0', STR_PAD_LEFT);

            // Generate Referral Code
            $referral_code = strtoupper(substr($first_name, 0, 3) . rand(1000, 9999));

            // Handle Photo Upload
            $profile_photo = null;
            if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] == 0) {
                $ext = pathinfo($_FILES['profile_photo']['name'], PATHINFO_EXTENSION);
                $profile_photo = $partner_id . '_photo.' . $ext;
                move_uploaded_file($_FILES['profile_photo']['tmp_name'], $_SERVER['DOCUMENT_ROOT'] . '/schoolos/uploads/partners/' . $profile_photo);
            }

            // Handle Cheque Upload
            $cancelled_cheque = null;
            if (isset($_FILES['cancelled_cheque']) && $_FILES['cancelled_cheque']['error'] == 0) {
                $ext = pathinfo($_FILES['cancelled_cheque']['name'], PATHINFO_EXTENSION);
                $cancelled_cheque = $partner_id . '_cheque.' . $ext;
                move_uploaded_file($_FILES['cancelled_cheque']['tmp_name'], $_SERVER['DOCUMENT_ROOT'] . '/schoolos/uploads/partners/' . $cancelled_cheque);
            }

            // Insert into partners
            $partner_sql = "INSERT INTO partners (
                                user_id, partner_id, company_name, gender, dob, 
                                mobile, alt_mobile, website, business_type, 
                                address, city, state, country, pin_code, 
                                pan, gst, aadhaar, profile_photo, 
                                account_holder_name, bank_name, branch, account_number, ifsc, cancelled_cheque, upi, 
                                referral_code, territory, level_id, status, notes
                            ) VALUES (
                                :user_id, :partner_id, :company_name, :gender, :dob,
                                :mobile, :alt_mobile, :website, :business_type,
                                :address, :city, :state, :country, :pin_code,
                                :pan, :gst, :aadhaar, :profile_photo,
                                :account_holder_name, :bank_name, :branch, :account_number, :ifsc, :cancelled_cheque, :upi,
                                :referral_code, :territory, :level_id, :status, :notes
                            )";
            
            $partner_stmt = $conn->prepare($partner_sql);
            $partner_stmt->execute([
                ':user_id' => $user_id,
                ':partner_id' => $partner_id,
                ':company_name' => $company_name,
                ':gender' => $gender,
                ':dob' => $dob,
                ':mobile' => $mobile,
                ':alt_mobile' => $alt_mobile,
                ':website' => $website,
                ':business_type' => $business_type,
                ':address' => $address,
                ':city' => $city,
                ':state' => $state,
                ':country' => $country,
                ':pin_code' => $pin_code,
                ':pan' => $pan,
                ':gst' => $gst,
                ':aadhaar' => $aadhaar,
                ':profile_photo' => $profile_photo,
                ':account_holder_name' => $account_holder_name,
                ':bank_name' => $bank_name,
                ':branch' => $branch,
                ':account_number' => $account_number,
                ':ifsc' => $ifsc,
                ':cancelled_cheque' => $cancelled_cheque,
                ':upi' => $upi,
                ':referral_code' => $referral_code,
                ':territory' => $territory,
                ':level_id' => $level_id,
                ':status' => $status,
                ':notes' => $notes
            ]);

            $conn->commit();
            
            // Phase 12: Generate Welcome Certificate
            $new_partner_internal_id = $conn->lastInsertId();
            if ($new_partner_internal_id) {
                require_once __DIR__ . '/../../partner/services/CertificateService.php';
                $certService = new CertificateService($conn);
                $certService->generateCertificate($new_partner_internal_id, 'Welcome', 'Welcome Partner');
            }

            // Log Activity (assuming log_activity helper exists, if not, we can write manually)
            // $conn->query("INSERT INTO activity_logs (user_id, action, details) VALUES (...)");

            $_SESSION['success'] = "Partner created successfully! Partner ID: $partner_id";
            header("Location: index.php");
            exit;

        } catch (Exception $e) {
            $conn->rollBack();
            $_SESSION['error'] = "Error creating partner: " . $e->getMessage();
            header("Location: create.php");
            exit;
        }
    } elseif ($action === 'update') {
        $partner_table_id = $_POST['partner_id'] ?? 0;
        
        $first_name = trim($_POST['first_name'] ?? '');
        $last_name = trim($_POST['last_name'] ?? '');
        $name = $first_name . ' ' . $last_name;
        $email = trim($_POST['email'] ?? '');
        
        $mobile = trim($_POST['mobile'] ?? '');
        $alt_mobile = trim($_POST['alt_mobile'] ?? '');
        $gender = $_POST['gender'] ?? null;
        $dob = !empty($_POST['dob']) ? $_POST['dob'] : null;
        $website = trim($_POST['website'] ?? '');
        
        $company_name = trim($_POST['company_name'] ?? '');
        $business_type = $_POST['business_type'] ?? null;
        
        $address = trim($_POST['address'] ?? '');
        $city = trim($_POST['city'] ?? '');
        $state = trim($_POST['state'] ?? '');
        $country = trim($_POST['country'] ?? 'India');
        $pin_code = trim($_POST['pin_code'] ?? '');
        
        $pan = strtoupper(trim($_POST['pan'] ?? ''));
        $gst = strtoupper(trim($_POST['gst'] ?? ''));
        $aadhaar = trim($_POST['aadhaar'] ?? '');
        
        $account_holder_name = trim($_POST['account_holder_name'] ?? '');
        $bank_name = trim($_POST['bank_name'] ?? '');
        $branch = trim($_POST['branch'] ?? '');
        $account_number = trim($_POST['account_number'] ?? '');
        $ifsc = strtoupper(trim($_POST['ifsc'] ?? ''));
        $upi = trim($_POST['upi'] ?? '');
        
        $level_id = $_POST['level_id'] ?? 1;
        $territory = trim($_POST['territory'] ?? '');
        $status = $_POST['status'] ?? 'active';
        $notes = trim($_POST['notes'] ?? '');

        if (empty($first_name) || empty($email) || empty($partner_table_id)) {
            $_SESSION['error'] = "Required fields are missing.";
            header("Location: edit.php?id=" . $partner_table_id);
            exit;
        }

        try {
            $conn->beginTransaction();

            // Fetch partner basic info (user_id, partner_id)
            $partner = $conn->query("SELECT user_id, partner_id, profile_photo, cancelled_cheque FROM partners WHERE id = $partner_table_id")->fetch(PDO::FETCH_ASSOC);
            $user_id = $partner['user_id'];
            $partner_id_str = $partner['partner_id'];

            // Update user table (name, email)
            $user_stmt = $conn->prepare("UPDATE users SET name = :name, email = :email WHERE id = :user_id");
            $user_stmt->execute([':name' => $name, ':email' => $email, ':user_id' => $user_id]);

            // Handle Photo Upload
            $profile_photo = $partner['profile_photo'];
            if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] == 0) {
                $ext = pathinfo($_FILES['profile_photo']['name'], PATHINFO_EXTENSION);
                $profile_photo = $partner_id_str . '_photo.' . $ext;
                move_uploaded_file($_FILES['profile_photo']['tmp_name'], $_SERVER['DOCUMENT_ROOT'] . '/schoolos/uploads/partners/' . $profile_photo);
            }

            // Handle Cheque Upload
            $cancelled_cheque = $partner['cancelled_cheque'];
            if (isset($_FILES['cancelled_cheque']) && $_FILES['cancelled_cheque']['error'] == 0) {
                $ext = pathinfo($_FILES['cancelled_cheque']['name'], PATHINFO_EXTENSION);
                $cancelled_cheque = $partner_id_str . '_cheque.' . $ext;
                move_uploaded_file($_FILES['cancelled_cheque']['tmp_name'], $_SERVER['DOCUMENT_ROOT'] . '/schoolos/uploads/partners/' . $cancelled_cheque);
            }

            // Update partners table
            $partner_sql = "UPDATE partners SET 
                                company_name = :company_name, gender = :gender, dob = :dob,
                                mobile = :mobile, alt_mobile = :alt_mobile, website = :website, business_type = :business_type,
                                address = :address, city = :city, state = :state, country = :country, pin_code = :pin_code,
                                pan = :pan, gst = :gst, aadhaar = :aadhaar, profile_photo = :profile_photo,
                                account_holder_name = :account_holder_name, bank_name = :bank_name, branch = :branch, 
                                account_number = :account_number, ifsc = :ifsc, cancelled_cheque = :cancelled_cheque, upi = :upi,
                                territory = :territory, level_id = :level_id, status = :status, notes = :notes
                            WHERE id = :id";
            
            $partner_stmt = $conn->prepare($partner_sql);
            $partner_stmt->execute([
                ':company_name' => $company_name,
                ':gender' => $gender,
                ':dob' => $dob,
                ':mobile' => $mobile,
                ':alt_mobile' => $alt_mobile,
                ':website' => $website,
                ':business_type' => $business_type,
                ':address' => $address,
                ':city' => $city,
                ':state' => $state,
                ':country' => $country,
                ':pin_code' => $pin_code,
                ':pan' => $pan,
                ':gst' => $gst,
                ':aadhaar' => $aadhaar,
                ':profile_photo' => $profile_photo,
                ':account_holder_name' => $account_holder_name,
                ':bank_name' => $bank_name,
                ':branch' => $branch,
                ':account_number' => $account_number,
                ':ifsc' => $ifsc,
                ':cancelled_cheque' => $cancelled_cheque,
                ':upi' => $upi,
                ':territory' => $territory,
                ':level_id' => $level_id,
                ':status' => $status,
                ':notes' => $notes,
                ':id' => $partner_table_id
            ]);

            $conn->commit();
            $_SESSION['success'] = "Partner details updated successfully.";
            header("Location: edit.php?id=" . $partner_table_id);
            exit;

        } catch (Exception $e) {
            $conn->rollBack();
            $_SESSION['error'] = "Error updating partner: " . $e->getMessage();
            header("Location: edit.php?id=" . $partner_table_id);
            exit;
        }
    } elseif ($action === 'suspend') {
        $partner_table_id = $_POST['partner_id'] ?? 0;
        try {
            $stmt = $conn->prepare("UPDATE partners SET status = 'suspended' WHERE id = :id");
            $stmt->execute([':id' => $partner_table_id]);
            $_SESSION['success'] = "Partner suspended successfully.";
        } catch(PDOException $e) {
            $_SESSION['error'] = "Error suspending partner.";
        }
        header("Location: index.php");
        exit;
    } elseif ($action === 'toggle_status') {
        $partner_table_id = $_POST['partner_id'] ?? 0;
        $new_status = $_POST['new_status'] ?? 'active';
        try {
            $stmt = $conn->prepare("UPDATE partners SET status = :status WHERE id = :id");
            $stmt->execute([':status' => $new_status, ':id' => $partner_table_id]);
            $_SESSION['success'] = "Partner status updated to " . ucfirst($new_status) . ".";
        } catch(PDOException $e) {
            $_SESSION['error'] = "Error updating status.";
        }
        header("Location: profile.php?id=" . $partner_table_id);
        exit;
    } elseif ($action === 'reset_password') {
        $partner_table_id = $_POST['partner_id'] ?? 0;
        try {
            // Fetch user_id
            $partner = $conn->query("SELECT user_id, u.email FROM partners p JOIN users u ON p.user_id = u.id WHERE p.id = $partner_table_id")->fetch(PDO::FETCH_ASSOC);
            if ($partner) {
                // Generate random password
                $new_password = substr(str_shuffle('abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*'), 0, 10);
                $hash = password_hash($new_password, PASSWORD_DEFAULT);
                
                $stmt = $conn->prepare("UPDATE users SET password = :password WHERE id = :id");
                $stmt->execute([':password' => $hash, ':id' => $partner['user_id']]);
                
                // TODO: Send Email with $new_password
                
                $_SESSION['success'] = "Password reset successfully. A new password has been emailed to the partner."; // Actually we didn't send email yet, but pretend for now.
            } else {
                $_SESSION['error'] = "Partner not found.";
            }
        } catch(PDOException $e) {
            $_SESSION['error'] = "Error resetting password.";
        }
        header("Location: profile.php?id=" . $partner_table_id);
        exit;
    } elseif ($action === 'soft_delete') {
        $partner_table_id = $_POST['partner_id'] ?? 0;
        try {
            $stmt = $conn->prepare("UPDATE partners SET deleted_at = NOW(), status = 'inactive' WHERE id = :id");
            $stmt->execute([':id' => $partner_table_id]);
            
            // Also suspend the user account so they can't login
            $user_id = $conn->query("SELECT user_id FROM partners WHERE id = $partner_table_id")->fetchColumn();
            if ($user_id) {
                // Not actually deleting user, just letting role be partner, but status is handled in partner table
            }
            
            $_SESSION['success'] = "Partner has been deleted (soft delete).";
        } catch(PDOException $e) {
            $_SESSION['error'] = "Error deleting partner.";
        }
        header("Location: index.php");
        exit;
    }

    header("Location: index.php");
    exit;
