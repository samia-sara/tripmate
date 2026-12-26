<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

require_once "DBconnect.php";

$message = "";
$message_type = "";


// ==========================================
// LOGIN PROCESS
// ==========================================

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = trim($_POST["bracu_mail"]);
    $password = $_POST["password"];


    // ==========================================
    // 1. CHECK EMPTY FIELDS
    // ==========================================

    if (empty($email) || empty($password)) {

        $message = "Please enter your email and password.";
        $message_type = "error";

    }


    // ==========================================
    // 2. CHECK EMAIL FORMAT
    // ==========================================

    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $message = "Please enter a valid email address.";
        $message_type = "error";

    }


    // ==========================================
    // 3. CHECK BRACU EMAIL
    // ==========================================

    elseif (!str_ends_with(
        strtolower($email),
        "@g.bracu.ac.bd"
    )) {

        $message = "Please use your BRACU email.";
        $message_type = "error";

    }


    else {

        // ==========================================
        // 4. FIND STUDENT
        // ==========================================

        $sql = "SELECT student.student_id,
                       student.bracu_mail,
                       student.name,
                       student.gender,
                       student.phone,
                       student.password,
                       verified_organizer.status AS organizer_status
                FROM student
                LEFT JOIN verified_organizer
                    ON verified_organizer.student_id = student.student_id
                WHERE student.bracu_mail = ?";

        $stmt = $conn->prepare($sql);


        if (!$stmt) {

            $message = "Database error: " . $conn->error;
            $message_type = "error";

        } else {

            $stmt->bind_param("s", $email);


            if (!$stmt->execute()) {

                $message = "Database error: " . $stmt->error;
                $message_type = "error";

            } else {

                $result = $stmt->get_result();


                // ==========================================
                // 5. CHECK USER
                // ==========================================

                if ($result->num_rows == 0) {

                    $message = "No account found with this email.";
                    $message_type = "error";

                } else {

                    $user = $result->fetch_assoc();


                    // ==========================================
                    // 6. VERIFY PASSWORD
                    // ==========================================

                    if (password_verify(
                        $password,
                        $user["password"]
                    )) {

                        // ==========================================
                        // 7. CREATE SESSION
                        // ==========================================

                        $_SESSION["student_id"] =
                            $user["student_id"];

                        $_SESSION["bracu_mail"] =
                            $user["bracu_mail"];

                        $_SESSION["name"] =
                            $user["name"];

                        $_SESSION["is_organizer"] =
                            $user["organizer_status"] === "approved";


                        // ==========================================
                        // 8. LOGIN SUCCESS
                        // ==========================================

                        header("Location: home.php");

                        exit();

                    } else {

                        $message =
                            "Incorrect password.";

                        $message_type =
                            "error";
                    }
                }
            }

            $stmt->close();
        }
    }
}

?>


<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Login - TripMate</title>

    <link
        rel="stylesheet"
        href="css/style.css?v=5"
    >

</head>


<body class="auth-page">


    <div class="auth-container">


        <!-- ==========================================
             LEFT SIDE
        =========================================== -->

        <div class="auth-info">


            <div class="logo">

                Trip<span>Mate</span>

            </div>


            <h1>

                Welcome back

            </h1>


            <p>

                Sign in to plan trips and travel with your community.

            </p>


        </div>


        <!-- ==========================================
             RIGHT SIDE
        =========================================== -->

        <div class="auth-form-container">


            <div class="auth-form">


                <!-- ==========================================
                     HEADER
                =========================================== -->

                <h2>
                    User Login
                </h2>


                <p class="subtitle">

                    Sign in to continue

                </p>


                <!-- ==========================================
                     MESSAGE
                =========================================== -->

                <?php if (!empty($message)): ?>

                    <div class="message
                        <?php echo $message_type; ?>">

                        <?php
                        echo htmlspecialchars($message);
                        ?>

                    </div>

                <?php endif; ?>


                <!-- ==========================================
                     LOGIN FORM
                =========================================== -->

                <form
                    method="POST"
                    action="login.php"
                >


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
                            value="<?php
                                echo htmlspecialchars(
                                    $email ?? ''
                                );
                            ?>"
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
                            placeholder="Enter your password"
                            required
                        >

                    </div>


                    <!-- LOGIN BUTTON -->

                    <button
                        type="submit"
                        class="auth-button"
                    >

                        Login

                    </button>


                </form>


                <!-- REGISTER -->

                <p class="login-link">

                    Don't have an account?

                    <a href="register.php">

                        Create Account

                    </a>

                </p>

                <p class="login-link">

                    Administrator?

                    <a href="admin_login.php">
                        Admin Login

                    </a>

                </p>


            </div>

        </div>

    </div>


</body>

</html>
