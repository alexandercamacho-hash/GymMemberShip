<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

/* ID Number: exactly xxxx-xxxx. */
test_check('valid ID Number', id_number_error('2023-0147') === null);
test_error('ID Number rejects no dash', id_number_error('20230147'), 'ID Number must follow the format xxxx-xxxx.');
test_error('ID Number rejects letters', id_number_error('20A3-0147'), 'ID Number must follow the format xxxx-xxxx.');

/* Name rules, exact handout messages. */
test_check('simple given name is valid', name_rules_error('Alexander', 'First Name') === null);
test_check('family name with a space is valid', name_rules_error('Dela Cruz', 'Family Name') === null);
test_error('name too short', name_rules_error('A', 'First Name'), 'First Name must be 2–50 characters.');
test_error('name too long', name_rules_error(str_repeat('A', 51), 'First Name'), 'First Name must be 2–50 characters.');
test_error('name rejects digits', name_rules_error('Juan2', 'First Name'), 'Numbers are not allowed in First Name.');
test_error('name rejects special characters', name_rules_error('Juan@', 'First Name'), 'Special characters are not allowed in First Name.');
test_error('name rejects double space', name_rules_error('Juan  Cruz', 'First Name'), 'Double space is not allowed.');
test_error('name rejects three identical letters', name_rules_error('Juaaan', 'First Name'), 'Three consecutive identical letters are not allowed.');
test_error('name rejects all capitals', name_rules_error('JUAN', 'First Name'), 'Do not use all capital letters.');
test_error('name requires a capital first letter', name_rules_error('juan', 'First Name'), 'First letter of your name must be capital.');
test_error('name rejects internal capitals', name_rules_error('JuAn', 'First Name'), 'Use capital only for the first letter of each word.');

/* Birthdate and age. */
test_check('adult birthdate is valid', birthdate_error('2000-01-01') === null);
test_error('invalid calendar date', birthdate_error('2000-02-30'), 'Enter a valid birthdate.');
test_error('future birthdate', birthdate_error(date('Y-m-d', strtotime('+1 day'))), 'Birthdate cannot be in the future.');
test_error('under 18', birthdate_error(date('Y-m-d', strtotime('-10 years'))), 'You must be at least 18 years old to register.');

/* Address fields. */
test_check('Purok with digit is valid', address_error('Purok 1', 'Purok / Street', 'alnum') === null);
test_error('Purok rejects punctuation', address_error('Purok#1', 'Purok / Street', 'alnum'), 'Purok / Street may contain letters, digits and spaces only.');
test_error('address rejects double space', address_error('Purok  1', 'Purok / Street', 'alnum'), 'Double space is not allowed.');
test_check('Barangay is valid', address_error('Lahug', 'Barangay', 'alpha') === null);
test_error('Barangay requires Title Case', address_error('lahug', 'Barangay', 'alpha'), 'Barangay must be in Title Case.');
test_error('Barangay rejects digits', address_error('Lahug1', 'Barangay', 'alpha'), 'Barangay may contain letters and spaces only.');
test_error('address too short', address_error('A', 'Barangay', 'alpha'), 'Barangay must be 2–50 characters.');
test_error('address too long', address_error(str_repeat('A', 51), 'Barangay', 'alpha'), 'Barangay must be 2–50 characters.');

/* ZIP, email, username. */
test_check('four-digit ZIP is valid', zip_error('8600') === null);
test_error('ZIP rejects three digits', zip_error('860'), 'ZIP Code must be exactly 4 digits.');
test_error('ZIP rejects letters', zip_error('86A0'), 'ZIP Code must be exactly 4 digits.');
test_check('normal email is valid', email_error('alex@example.com') === null);
test_error('email without at-sign', email_error('alex.example.com'), 'Please enter a valid email address.');
test_error('email with a space', email_error('alex @example.com'), 'Please enter a valid email address.');
test_error('email over 100 characters', email_error(str_repeat('a', 100) . '@x.com'), 'Please enter a valid email address.');
test_check('username with letters and digits is valid', username_rules_error('alex01') === null);
test_error('username rejects a leading digit', username_rules_error('1alex01'), 'Username must start with a letter and contain letters and digits only.');
test_error('username rejects underscore', username_rules_error('alex_01'), 'Username must start with a letter and contain letters and digits only.');
test_error('username too short', username_rules_error('abcde'), 'Username must be 6–20 characters.');
test_error('username too long', username_rules_error(str_repeat('a', 21)), 'Username must be 6–20 characters.');

/* Password rules and strength. */
test_check('strong password is valid', password_rules_error('Str0ng!Pass') === null);
test_error('password too short', password_rules_error('Ab1!'), 'Password must be at least 8 characters.');
test_error('password too long', password_rules_error(str_repeat('Aa1!', 20)), 'Password must not exceed 64 characters.');
test_error('password needs uppercase', password_rules_error('str0ng!pass'), 'Password must contain at least one uppercase letter.');
test_error('password needs lowercase', password_rules_error('STR0NG!PASS'), 'Password must contain at least one lowercase letter.');
test_error('password needs digit', password_rules_error('Strong!Pass'), 'Password must contain at least one digit.');
test_error('password needs symbol', password_rules_error('StrongPass1'), 'Password must contain at least one special character.');
test_same('empty password is Weak', 'Weak', password_strength_label(''));
test_same('short password score is 0', 0, password_score('abc'));
test_same('seven mixed letters score is 1', 1, password_score('Abcdefg'));
test_same('letter case plus digit score is 2', 2, password_score('Abcdefg1'));
test_same('full password score is 3', 3, password_score('Abcdef1!'));
test_same('full password label is Strong', 'Strong', password_strength_label('Abcdef1!'));

/* Free-text system fields. */
test_check('valid mobile number', mobile_error('09171234567') === null);
test_error('mobile number too short', mobile_error('0917123456'), 'Contact number must be 11 digits and start with 09.');
test_error('mobile number with country code', mobile_error('+639171234567'), 'Contact number must be 11 digits and start with 09.');
test_check('Monthly is a valid plan', plan_error('Monthly') === null);
test_error('unknown plan', plan_error('Weekly'), 'Please select a valid membership plan.');
test_check('valid start date', start_date_error('2026-12-03') === null);
test_error('impossible start date', start_date_error('2026-02-30'), 'Membership Start Date must be a valid date.');
test_check('300-character medical note is valid', medical_notes_error(str_repeat('a', 300)) === null);
test_error('301-character medical note', medical_notes_error(str_repeat('a', 301)), 'Medical Notes must not exceed 300 characters.');
test_check('100-character goal is valid', goals_error(str_repeat('a', 100)) === null);
test_error('101-character goal', goals_error(str_repeat('a', 101)), 'Fitness Goals must not exceed 100 characters.');

/* Security answers and question bank. */
test_check('simple answer is valid', answer_error('adobo') === null);
test_error('answer too short', answer_error('a'), 'Answer must be 2–50 characters.');
test_error('answer rejects digits', answer_error('adobo1'), 'Answer may contain letters and spaces only.');
test_error('answer rejects double space', answer_error('ado  bo'), 'Double space is not allowed.');
test_same('answer normalization trims and lowercases', 'adobo', normalize_answer('  ADOBO  '));
$hash = password_hash('adobo', PASSWORD_DEFAULT);
test_check('answer hash verifies', verify_answer_hash('Adobo', $hash));
test_check('wrong answer hash is rejected', !verify_answer_hash('cruz', $hash));
test_same('eight security questions are available', 8, count(auth_questions()));
test_same('sample bank returns three questions', 3, count(sample_auth_questions()));
test_same('sample question A uses Q1', 'Q1', sample_auth_questions()['A']['key']);

exit(test_summary());