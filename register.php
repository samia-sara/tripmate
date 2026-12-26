<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once "DBconnect.php";

$message = "";
$message_type = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $student_id = trim($_POST["student_id"]);
    $name = trim($_POST["name"]);
    $email = trim($_POST["bracu_mail"]);
    $gender = trim($_POST["gender"]);
    $phone = trim($_POST["phone"]);
    $password = $_POST["password"];
    $confirm_password = $_POST["confirm_password"];


    // ==========================================
    // 1. Check empty fields
    // ==========================================

    if (
        empty($student_id) ||
        empty($name) ||
        empty($email) ||
        empty($gender) ||
        empty($phone) ||
        empty($password) ||
        empty($confirm_password)
    ) {

        $message = "All fields are required.";
        $message_type = "error";

    }


    // ==========================================
    // 2. Check email format
    // ==========================================

    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $message = "Please enter a valid email address.";
        $message_type = "error";

    }


    // ==========================================
    // 3. Check BRACU email
    // ==========================================

    elseif (!str_ends_with(strtolower($email), "@g.bracu.ac.bd")) {

        $message = "Please use your BRACU email.";
        $message_type = "error";

    }


    // ==========================================
    // 4. Check password length
    // ==========================================

    elseif (strlen($password) < 6) {

        $message = "Password must be at least 6 characters.";
        $message_type = "error";

    }


    // ==========================================
    // 5. Check password confirmation
    // ==========================================

    elseif ($password !== $confirm_password) {

        $message = "Passwords do not match.";
        $message_type = "error";

    }


    else {

        // ==========================================
        // 6. Check if email already exists
        // ==========================================

        $sql = "SELECT student_id
                FROM student
                WHERE bracu_mail = ? OR student_id = ?";

        $stmt = $conn->prepare($sql);

        if (!$stmt) {

            $message = "Database error: " . $conn->error;
            $message_type = "error";

        } else {

            $stmt->bind_param("ss", $email, $student_id);

            if (!$stmt->execute()) {

                $message = "Database error: " . $stmt->error;
                $message_type = "error";

            } else {

                $result = $stmt->get_result();

                if ($result->num_rows > 0) {

                    $message = "This student ID or email is already registered.";
                    $message_type = "error";

                }

            }

            $stmt->close();
        }


        // ==========================================
        // 7. Insert new student
        // ==========================================

        if (empty($message)) {

            // Hash password
            $hashed_password = password_hash(
                $password,
                PASSWORD_DEFAULT
            );


            $sql = "INSERT INTO student
                    (student_id, bracu_mail, name, gender, phone, password)
                    VALUES (?, ?, ?, ?, ?, ?)";

            $stmt = $conn->prepare($sql);


            if (!$stmt) {

                $message = "Database error: " . $conn->error;
                $message_type = "error";

            } else {

                $stmt->bind_param(
                    "ssssss",
                    $student_id,
                    $email,
                    $name,
                    $gender,
                    $phone,
                    $hashed_password
                );


                if ($stmt->execute()) {

                    $verification = $conn->prepare(
                        "INSERT INTO verified_organizer (student_id) VALUES (?)"
                    );
                    $verification->bind_param("s", $student_id);
                    $verification->execute();
                    $verification->close();

                    $message = "Registration successful! An admin must verify you before you can organize trips.";
                    $message_type = "success";

                } else {

                    $message = "Registration failed: " . $stmt->error;
                    $message_type = "error";

                }


                $stmt->close();
            }
        }
    }
}

?>


<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Register - TripMate</title>

    <link rel="stylesheet"
          href="css/style.css?v=2">

</head>


<body class="auth-page register-page">


    <div class="auth-container">


        <!-- ==========================================
             LEFT SIDE
        =========================================== -->

        <div class="auth-info">

            <div class="logo">

                Trip<span>Mate</span>

            </div>


            <h1>

                Join TripMate

            </h1>


            <p>

                Create an account and start planning trips with others.

            </p>

        </div>


        <!-- ==========================================
             RIGHT SIDE
        =========================================== -->

        <div class="auth-form-container">


            <div class="auth-form">


                <h2>
                    Register
                </h2>


                <p class="subtitle">

                    Enter your student details

                </p>


                <!-- ==========================================
                     MESSAGE
                =========================================== -->

                <?php if (!empty($message)): ?>

                    <div class="message <?php echo $message_type; ?>">

                        <?php
                        echo htmlspecialchars($message);
                        ?>

                    </div>

                <?php endif; ?>


                <!-- ==========================================
                     REGISTRATION FORM
                =========================================== -->

                <form method="POST"
                      action="register.php">


                    <!-- STUDENT ID -->

                    <div class="form-group">

                        <label for="student_id">
                            BRACU Student ID
                        </label>

                        <input
                            type="text"
                            id="student_id"
                            name="student_id"
                            placeholder="Example: 22101001"
                            value="<?php echo htmlspecialchars($student_id ?? ''); ?>"
                            required
                        >

                    </div>


                    <!-- NAME -->

                    <div class="form-group">

                        <label for="name">
                            Full Name
                        </label>


                        <input
                            type="text"
                            id="name"
                            name="name"
                            placeholder="Enter your full name"
                            value="<?php echo htmlspecialchars($name ?? ''); ?>"
                            required
                        >

                    </div>


                    <!-- EMAIL -->

                    <div class="form-group">

                        <label for="bracu_mail">
                            BRACU Email
                        </label>


                        <input
                            type="email"
                            id="bracu_mail"
                            name="bracu_mail"
                            placeholder="example@g.bracu.ac.bd"
                            value="<?php echo htmlspecialchars($email ?? ''); ?>"
                            required
                        >

                    </div>


                    <!-- GENDER -->

                    <div class="form-group">

                        <label for="gender">
                            Gender
                        </label>


                        <select
                            id="gender"
                            name="gender"
                            required
                        >

                            <option value="">
                                Select your gender
                            </option>


                            <option value="Male"
                                <?php
                                if (($gender ?? '') == "Male")
                                    echo "selected";
                                ?>>
                                Male
                            </option>


                            <option value="Female"
                                <?php
                                if (($gender ?? '') == "Female")
                                    echo "selected";
                                ?>>
                                Female
                            </option>


                            <option value="Other"
                                <?php
                                if (($gender ?? '') == "Other")
                                    echo "selected";
                                ?>>
                                Other
                            </option>

                        </select>

                    </div>


                    <!-- PHONE -->

                    <div class="form-group">

                        <label for="phone">
                            Phone Number
                        </label>


                        <input
                            type="text"
                            id="phone"
                            name="phone"
                            placeholder="01XXXXXXXXX"
                            value="<?php echo htmlspecialchars($phone ?? ''); ?>"
                            required
                        >

                    </div>


                    <!-- PASSWORD -->

                    <div class="form-group">

                        <label for="password">
                            Password
                        </label>


                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Create a password"
                            required
                        >

                    </div>


                    <!-- CONFIRM PASSWORD -->

                    <div class="form-group">

                        <label for="confirm_password">
                            Confirm Password
                        </label>


                        <input
                            type="password"
                            id="confirm_password"
                            name="confirm_password"
                            placeholder="Confirm your password"
                            required
                        >

                    </div>


                    <!-- BUTTON -->

                    <button
                        type="submit"
                        class="auth-button"
                    >

                        Create Account

                    </button>


                </form>


                <!-- LOGIN -->

                <p class="login-link">

                    Already have an account?

                    <a href="login.php">
                        Login
                    </a>

                </p>


            </div>

        </div>

    </div>


</body>

</html>
