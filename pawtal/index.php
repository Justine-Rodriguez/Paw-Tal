<?php
session_start();

require_once "db_connect.php";

$allowedServices = [
    "Wellness Check-up",
    "Vaccination",
    "Deworming",
    "Basic Grooming (Bath and Blow Dry)",
    "Full Grooming (Haircut and Styling)",
    "Nail Trimming",
    "Dental Cleaning",
    "Other Consultation"
];

$allowedSpecies = [
    "Aspin (Askal) - Dog",
    "Labrador Retriever - Dog",
    "German Shepherd - Dog",
    "Golden Retriever - Dog",
    "Shih Tzu - Dog",
    "Chihuahua - Dog",
    "Pomeranian - Dog",
    "Siberian Husky - Dog",
    "Puspin (Pusang Pinoy) - Cat",
    "Persian - Cat",
    "Siamese - Cat",
    "Maine Coon - Cat",
    "Ragdoll - Cat",
    "British Shorthair - Cat",
    "Other - Please specify"
];


$values = [
    "owner_name" => "",
    "contact" => "",
    "email" => "",
    "pet_name" => "",
    "pet_species_breed" => "",
    "other_species" => "",
    "service_needed" => "",
    "appointment_date" => ""
];

$errors = [];
$invalidFields = [];
$successMessage = "";
$speciesForDatabase = "";

$today = date("Y-m-d");

if ($_SERVER["REQUEST_METHOD"] === "POST") {
   
    foreach ($values as $fieldName => $oldValue) {
        $values[$fieldName] = isset($_POST[$fieldName]) ? trim($_POST[$fieldName]) : "";
    }

    
    if ($values["owner_name"] === "") {
        $errors[] = "Owner Name is required.";
        $invalidFields["owner_name"] = true;
    } elseif (strlen($values["owner_name"]) < 2 || strlen($values["owner_name"]) > 100) {
        $errors[] = "Owner Name must be between 2 and 100 characters.";
        $invalidFields["owner_name"] = true;
    } elseif (!preg_match("/^[A-Za-z .'-]+$/", $values["owner_name"])) {
        $errors[] = "Owner Name may contain letters, spaces, periods, apostrophes, and hyphens only.";
        $invalidFields["owner_name"] = true;
    }

    if ($values["contact"] === "") {
        $errors[] = "Contact Number is required.";
        $invalidFields["contact"] = true;
    } elseif (strlen($values["contact"]) > 20) {
        $errors[] = "Contact Number must not exceed 20 characters.";
        $invalidFields["contact"] = true;
    } elseif (!preg_match("/^\+?[0-9\s\-()]+$/", $values["contact"])) {
        $errors[] = "Contact Number contains invalid characters.";
        $invalidFields["contact"] = true;
    } else {
        $digitCount = strlen(preg_replace("/[^0-9]/", "", $values["contact"]));
        if ($digitCount < 7 || $digitCount > 15) {
            $errors[] = "Contact Number must contain between 7 and 15 digits.";
            $invalidFields["contact"] = true;
        }
    }

    if ($values["email"] === "") {
        $errors[] = "Email Address is required.";
        $invalidFields["email"] = true;
    } elseif (strlen($values["email"]) > 100) {
        $errors[] = "Email Address must not exceed 100 characters.";
        $invalidFields["email"] = true;
    } elseif (!filter_var($values["email"], FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
        $invalidFields["email"] = true;
    }

    if ($values["pet_name"] === "") {
        $errors[] = "Pet Name is required.";
        $invalidFields["pet_name"] = true;
    } elseif (strlen($values["pet_name"]) > 100) {
        $errors[] = "Pet Name must not exceed 100 characters.";
        $invalidFields["pet_name"] = true;
    }

    if ($values["pet_species_breed"] === "") {
        $errors[] = "Pet Species / Breed is required.";
        $invalidFields["pet_species_breed"] = true;
    } elseif (!in_array($values["pet_species_breed"], $allowedSpecies, true)) {
        $errors[] = "Please select a valid species or breed.";
        $invalidFields["pet_species_breed"] = true;
    } elseif ($values["pet_species_breed"] === "Other - Please specify") {
        if ($values["other_species"] === "") {
            $errors[] = "Please enter the pet species or breed.";
            $invalidFields["other_species"] = true;
        } elseif (strlen($values["other_species"]) > 100) {
            $errors[] = "Other Pet Species / Breed must not exceed 100 characters.";
            $invalidFields["other_species"] = true;
        } elseif (strlen("Other - " . $values["other_species"]) > 100) {
            $errors[] = "Pet Species / Breed must not exceed 100 characters total.";
            $invalidFields["other_species"] = true;
        } else {
            $speciesForDatabase = "Other - " . $values["other_species"];
        }
    } else {
        $speciesForDatabase = $values["pet_species_breed"];
    }

    if ($values["service_needed"] === "") {
        $errors[] = "Service Needed is required.";
        $invalidFields["service_needed"] = true;
    } elseif (!in_array($values["service_needed"], $allowedServices, true)) {
        $errors[] = "Please select a valid service.";
        $invalidFields["service_needed"] = true;
    }

    if ($values["appointment_date"] === "") {
        $errors[] = "Appointment Date is required.";
        $invalidFields["appointment_date"] = true;
    } elseif (!preg_match("/^\d{4}-\d{2}-\d{2}$/", $values["appointment_date"])) {
        $errors[] = "Please enter a valid appointment date.";
        $invalidFields["appointment_date"] = true;
    } else {
        $dateParts = explode("-", $values["appointment_date"]);
        if (!checkdate((int)$dateParts[1], (int)$dateParts[2], (int)$dateParts[0])) {
            $errors[] = "Please enter a valid appointment date.";
            $invalidFields["appointment_date"] = true;
        } elseif ($values["appointment_date"] < $today) {
            $errors[] = "Appointment Date cannot be earlier than today.";
            $invalidFields["appointment_date"] = true;
        }
    }

    if (empty($errors)) {
        $duplicateSql = "SELECT id FROM appointments
                         WHERE email = ? AND pet_name = ? AND service_needed = ? AND appointment_date = ?
                         LIMIT 1";
        $duplicateStatement = mysqli_prepare($conn, $duplicateSql);

        if ($duplicateStatement) {
            mysqli_stmt_bind_param(
                $duplicateStatement,
                "ssss",
                $values["email"],
                $values["pet_name"],
                $values["service_needed"],
                $values["appointment_date"]
            );

            mysqli_stmt_execute($duplicateStatement);
            mysqli_stmt_store_result($duplicateStatement);

            if (mysqli_stmt_num_rows($duplicateStatement) > 0) {
                $errors[] = "This appointment has already been booked. Please choose a different date or service.";
            }

            mysqli_stmt_close($duplicateStatement);
        } else {
            $errors[] = "Sorry, we could not verify the appointment right now. Please try again.";
        }
    }

    if (empty($errors)) {
        $sql = "INSERT INTO appointments
                (owner_name, contact, email, pet_name, pet_species_breed, service_needed, appointment_date, date_registered)
                VALUES (?, ?, ?, ?, ?, ?, ?, CURDATE())";

        try {
            $statement = mysqli_prepare($conn, $sql);

            if ($statement) {
                mysqli_stmt_bind_param(
                    $statement,
                    "sssssss",
                    $values["owner_name"],
                    $values["contact"],
                    $values["email"],
                    $values["pet_name"],
                    $speciesForDatabase,
                    $values["service_needed"],
                    $values["appointment_date"]
                );

                mysqli_stmt_execute($statement);

                $petName = $values["pet_name"];
                mysqli_stmt_close($statement);

                $_SESSION["success_pet"] = $petName;
                header("Location: index.php");
                exit;
            } else {
                throw new mysqli_sql_exception("Unable to prepare appointment insert.");
            }
        } catch (mysqli_sql_exception $exception) {
            $errors[] = "Oops! We couldn't save your appointment right now. Please try again.";
        }
    }

    $values["owner_name"] = formatName($values["owner_name"]);
    $values["pet_name"] = formatName($values["pet_name"]);
}

function escapeHtml($value) {
    return htmlspecialchars($value, ENT_QUOTES, "UTF-8");
}

function formatName($name) {
    $name = preg_replace('/\s+/', ' ', trim($name));
    return ucwords(strtolower($name));
}

$bookedAppointments = [];
$bookedSql = "SELECT id, owner_name, pet_name, pet_species_breed, service_needed, appointment_date, date_registered
              FROM appointments
              ORDER BY appointment_date ASC, id DESC";
$bookedResult = mysqli_query($conn, $bookedSql);

if ($bookedResult) {
    while ($appointment = mysqli_fetch_assoc($bookedResult)) {
        $bookedAppointments[] = $appointment;
    }
    mysqli_free_result($bookedResult);
}

$successMessage = "";

if (isset($_SESSION["success_pet"])) {
    $successPetName = trim($_SESSION["success_pet"]);
    $successMessage = "Yay! Your appointment request";
    if ($successPetName !== "") {
        $successMessage .= " for " . escapeHtml($successPetName);
    }
    $successMessage .= " has been saved. See you soon at Paw-tal!";

    unset($_SESSION["success_pet"]);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paw-tal - Pet Portal</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@500;600;700&family=Nunito:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header class="header-bar">
        <div class="brand">
            <span class="brand-paw" aria-hidden="true">🐾</span>
            <div>
                <h1>Paw-tal </h1>
                <p>Pet Veterinary and Grooming Services.</p>
            </div>
            <button type="button" class="theme-toggle" id="themeToggle" aria-label="Switch to dark mode" aria-pressed="false">
                <span class="theme-icon" aria-hidden="true">☀️</span>
                <span class="theme-label">Light</span>
            </button>
        </div>
    </header>

    <main>
        <section class="hero" aria-labelledby="welcome-title">
            <div class="hero-copy">
                <p class="eyebrow"><span aria-hidden="true">✦</span> Welcome, pet parent!</p>
                <h2 id="welcome-title">Because every furry friend deserves the best care.</h2>
                <p>Request a vet visit or grooming session in just a few friendly steps.</p>
                <div class="paw-row" aria-hidden="true">🐾 &nbsp; 🦴 &nbsp; 🐾</div>
            </div>

            <div class="hero-dogs" aria-label="Dog photos">
                <div class="dog-frame dog-frame-one">
                    <img src="images/dog-1.png" alt="Small black and tan dog sitting and looking back">
                </div>
                <div class="dog-frame dog-frame-two">
                    <img src="images/dog-2.png" alt="Siberian husky with blue eyes and its tongue out">
                </div>
            </div>
        </section>

        <section class="form-card" aria-labelledby="form-title">
            <div class="form-title-bar">
                <h2 id="form-title"><span aria-hidden="true">🐾</span> Appointment Registration Form</h2>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="message error-message" role="alert">
                    <strong><span aria-hidden="true">♡</span> Please check the following:</strong>
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo escapeHtml($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if ($successMessage !== ""): ?>
                <div class="message success-message" role="status">
                    <span class="message-icon" aria-hidden="true">🐾</span>
                    <p><?php echo $successMessage; ?></p>
                </div>
            <?php endif; ?>

            <form action="index.php" method="POST" class="appointment-form">
                <div class="form-row">
                    <label for="owner_name">Owner Name <span class="required" aria-hidden="true">*</span></label>
                    <input class="<?php echo isset($invalidFields['owner_name']) ? 'invalid' : ''; ?>"
                           type="text" id="owner_name" name="owner_name" maxlength="100"
                           placeholder="Enter owner's full name" required
                           value="<?php echo escapeHtml($values['owner_name']); ?>">
                </div>

                <div class="form-row">
                    <label for="contact">Contact Number <span class="required" aria-hidden="true">*</span></label>
                    <input class="<?php echo isset($invalidFields['contact']) ? 'invalid' : ''; ?>"
                           type="tel" id="contact" name="contact" maxlength="20"
                           placeholder="Enter contact number" required
                           value="<?php echo escapeHtml($values['contact']); ?>">
                </div>

                <div class="form-row">
                    <label for="email">Email Address <span class="required" aria-hidden="true">*</span></label>
                    <input class="<?php echo isset($invalidFields['email']) ? 'invalid' : ''; ?>"
                           type="email" id="email" name="email" maxlength="100"
                           placeholder="Enter email address" required
                           value="<?php echo escapeHtml($values['email']); ?>">
                </div>

                <div class="form-row">
                    <label for="pet_name">Pet Name <span class="required" aria-hidden="true">*</span></label>
                    <input class="<?php echo isset($invalidFields['pet_name']) ? 'invalid' : ''; ?>"
                           type="text" id="pet_name" name="pet_name" maxlength="100"
                           placeholder="Enter pet's name" required
                           value="<?php echo escapeHtml($values['pet_name']); ?>">
                </div>

                <div class="form-row">
                    <label for="pet_species_breed">Pet Species / Breed <span class="required" aria-hidden="true">*</span></label>
                    <div class="field-with-helper">
                        <select class="<?php echo isset($invalidFields['pet_species_breed']) ? 'invalid' : ''; ?>"
                                id="pet_species_breed" name="pet_species_breed" required>
                            <option value="" disabled <?php echo $values['pet_species_breed'] === '' ? 'selected' : ''; ?>>Select Species / Breed</option>
                            <?php foreach ($allowedSpecies as $species): ?>
                                <option value="<?php echo escapeHtml($species); ?>" <?php echo $values['pet_species_breed'] === $species ? 'selected' : ''; ?>>
                                    <?php echo escapeHtml($species); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div id="otherSpeciesField" class="other-species-field" <?php echo $values['pet_species_breed'] === 'Other - Please specify' ? '' : 'hidden'; ?>>
                            <label for="other_species">Other species or breed <span class="required" aria-hidden="true">*</span></label>
                            <input class="<?php echo isset($invalidFields['other_species']) ? 'invalid' : ''; ?>"
                                   type="text" id="other_species" name="other_species" maxlength="100"
                                   placeholder="Enter the species or breed"
                                   value="<?php echo escapeHtml($values['other_species']); ?>">
                        </div>
                        <small>Choose a common dog or cat option. Use “Other” if it is not listed.</small>
                    </div>
                </div>

                <div class="form-row">
                    <label for="service_needed">Service Needed <span class="required" aria-hidden="true">*</span></label>
                    <select class="<?php echo isset($invalidFields['service_needed']) ? 'invalid' : ''; ?>"
                            id="service_needed" name="service_needed" required>
                        <option value="" disabled <?php echo $values['service_needed'] === '' ? 'selected' : ''; ?>>Select Service</option>
                        <?php foreach ($allowedServices as $service): ?>
                            <option value="<?php echo escapeHtml($service); ?>" <?php echo $values['service_needed'] === $service ? 'selected' : ''; ?>>
                                <?php echo escapeHtml($service); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-row">
                    <label for="appointment_date">Appointment Date <span class="required" aria-hidden="true">*</span></label>
                    <input class="<?php echo isset($invalidFields['appointment_date']) ? 'invalid' : ''; ?>"
                           type="date" id="appointment_date" name="appointment_date"
                           min="<?php echo $today; ?>" required
                           value="<?php echo escapeHtml($values['appointment_date']); ?>">
                </div>

                <div class="form-actions">
                    <button type="submit" class="button primary-button">
                        <span aria-hidden="true">🐾</span> Book Appointment
                    </button>
                </div>
            </form>

            <script>
                const speciesSelect = document.getElementById("pet_species_breed");
                const otherSpeciesField = document.getElementById("otherSpeciesField");
                const otherSpeciesInput = document.getElementById("other_species");

                function toggleOtherSpecies() {
                    const showOther = speciesSelect.value === "Other - Please specify";
                    otherSpeciesField.hidden = !showOther;
                    otherSpeciesInput.required = showOther;
                }

                speciesSelect.addEventListener("change", toggleOtherSpecies);
                toggleOtherSpecies();

                const themeToggle = document.getElementById("themeToggle");
                const themeIcon = themeToggle.querySelector(".theme-icon");
                const themeLabel = themeToggle.querySelector(".theme-label");

                function applyTheme(theme) {
                    const darkMode = theme === "dark";
                    document.body.classList.toggle("dark-mode", darkMode);
                    themeToggle.setAttribute("aria-pressed", darkMode ? "true" : "false");
                    themeToggle.setAttribute("aria-label", darkMode ? "Switch to light mode" : "Switch to dark mode");
                    themeIcon.textContent = darkMode ? "🌙" : "☀️";
                    themeLabel.textContent = darkMode ? "Dark" : "Light";
                }

                const savedTheme = localStorage.getItem("pawtal-theme");
                applyTheme(savedTheme === "dark" ? "dark" : "light");

                themeToggle.addEventListener("click", function () {
                    const nextTheme = document.body.classList.contains("dark-mode") ? "light" : "dark";
                    applyTheme(nextTheme);
                    localStorage.setItem("pawtal-theme", nextTheme);
                });

                const nameInputs = [document.getElementById("owner_name"), document.getElementById("pet_name")];

                nameInputs.forEach(function (nameInput) {
                    nameInput.addEventListener("input", function () {
                        nameInput.value = nameInput.value
                            .replace(/\s+/g, " ")
                            .toLowerCase()
                            .replace(/(^|[ .'-])([a-z])/g, function (_, separator, letter) {
                                return separator + letter.toUpperCase();
                            });
                    });
                });
            </script>
        </section>

        <section class="booked-section" aria-labelledby="booked-title">
            <div class="booked-title-bar">
                <h2 id="booked-title"><span aria-hidden="true">📅</span> Booked Appointments</h2>
                <p><?php echo count($bookedAppointments); ?> appointment(s) found</p>
            </div>

            <?php if (empty($bookedAppointments)): ?>
                <p class="booked-empty">No appointments have been booked yet.</p>
            <?php else: ?>
                <div class="booked-table-wrap">
                    <table class="booked-table">
                        <thead>
                            <tr>
                                <th>No.</th>
                                <th>Appointment Date</th>
                                <th>Owner</th>
                                <th>Pet</th>
                                <th>Species / Breed</th>
                                <th>Service</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($bookedAppointments as $index => $appointment): ?>
                                <?php
                                $status = $appointment['appointment_date'] < $today ? 'Done' : 'Upcoming';
                                $statusClass = $status === 'Done' ? 'status-done' : 'status-upcoming';
                                ?>
                                <tr>
                                    <td data-label="No."><?php echo $index + 1; ?></td>
                                    <td data-label="Appointment Date"><?php echo escapeHtml(date("M j, Y", strtotime($appointment['appointment_date']))); ?></td>
                                    <td data-label="Owner"><?php echo escapeHtml($appointment['owner_name']); ?></td>
                                    <td data-label="Pet"><?php echo escapeHtml($appointment['pet_name']); ?></td>
                                    <td data-label="Species / Breed"><?php echo escapeHtml($appointment['pet_species_breed']); ?></td>
                                    <td data-label="Service"><?php echo escapeHtml($appointment['service_needed']); ?></td>
                                    <td data-label="Status"><span class="status-badge <?php echo $statusClass; ?>"><?php echo $status; ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </main>

    <footer>
        Made with love for furry friends. <strong>Paw-tal (Pet Portal)</strong>
    </footer>
</body>
</html>
