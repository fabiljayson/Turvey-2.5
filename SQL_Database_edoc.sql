-- phpMyAdmin SQL Dump
-- version 4.8.5
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: Jun 19, 2022 at 01:39 PM
-- Server version: 5.7.26
-- PHP Version: 7.3.5

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `edoc`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin`
--

DROP TABLE IF EXISTS `admin`;
CREATE TABLE IF NOT EXISTS `admin` (
  `aemail` varchar(255) NOT NULL,
  `apassword` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`aemail`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

--
-- Dumping data for table `admin`
--

INSERT INTO `admin` (`aemail`, `apassword`) VALUES
('admin@edoc.com', '123');

-- --------------------------------------------------------

--
-- Table structure for table `appointment`
--

DROP TABLE IF EXISTS `appointment`;
CREATE TABLE IF NOT EXISTS `appointment` (
  `appoid` int(11) NOT NULL AUTO_INCREMENT,
  `pid` int(10) DEFAULT NULL,
  `apponum` int(3) DEFAULT NULL,
  `scheduleid` int(10) DEFAULT NULL,
  `appodate` date DEFAULT NULL,
  `start_time` TIME NOT NULL,
  `end_time` TIME NOT NULL,
  `status` ENUM('scheduled', 'completed', 'cancelled', 'in-progress') DEFAULT 'scheduled',
  `call_started` TINYINT(1) DEFAULT 0,
  `call_start_time` DATETIME NULL,
  PRIMARY KEY (`appoid`),
  KEY `pid` (`pid`),
  KEY `scheduleid` (`scheduleid`)
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `doctor`
--

DROP TABLE IF EXISTS `doctor`;
CREATE TABLE IF NOT EXISTS `doctor` (
  `docid` int(11) NOT NULL AUTO_INCREMENT,
  `docemail` varchar(255) DEFAULT NULL,
  `docname` varchar(255) DEFAULT NULL,
  `docpassword` varchar(255) DEFAULT NULL,
  `docnic` varchar(15) DEFAULT NULL,
  `doctel` varchar(15) DEFAULT NULL,
  `specialties` int(2) DEFAULT NULL,
  PRIMARY KEY (`docid`),
  KEY `specialties` (`specialties`)
) ENGINE=InnoDB AUTO_INCREMENT=101 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `doctor`
--

INSERT INTO `doctor` (`docid`, `docemail`, `docname`, `docpassword`, `docnic`, `doctel`, `specialties`) VALUES
(1, 'doctor@edoc.com', 'Dr. Jean Dupont', '123', '000000000', '0110000000', 18),
(2, 'dr.martin@edoc.com', 'Dr. Martin Ngassa', '123', '123456789', '0220000000', 5),
(3, 'dr.ngono@edoc.com', 'Dr. Ngono Marie', '123', '987654321', '0330000000', 32),
(4, 'dr.kamga@edoc.com', 'Dr. Kamga Paul', '123', '112233445', '0440000000', 13),
(5, 'dr.ndongo@edoc.com', 'Dr. Ndongo Claire', '123', '556677889', '0550000000', 29);

-- --------------------------------------------------------

--
-- Table structure for table `patient`
--

DROP TABLE IF EXISTS `patient`;
CREATE TABLE IF NOT EXISTS `patient` (
  `pid` int(11) NOT NULL AUTO_INCREMENT,
  `pemail` varchar(255) DEFAULT NULL,
  `pname` varchar(255) DEFAULT NULL,
  `ppassword` varchar(255) DEFAULT NULL,
  `paddress` varchar(255) DEFAULT NULL,
  `pnic` varchar(15) DEFAULT NULL,
  `pdob` date DEFAULT NULL,
  `ptel` varchar(15) DEFAULT NULL,
  PRIMARY KEY (`pid`)
) ENGINE=InnoDB AUTO_INCREMENT=1001 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `patient`
--

INSERT INTO `patient` (`pid`, `pemail`, `pname`, `ppassword`, `paddress`, `pnic`, `pdob`, `ptel`) VALUES
(1, 'patient@edoc.com', 'Marie Mbarga', '123', 'Yaoundé, Cameroun', '0000000000', '1990-05-15', '0120000000'),
(2, 'emhashenudara@gmail.com', 'Hashen Udara', '123', 'Douala, Cameroun', '0110000000', '1985-08-22', '0700000000'),
(3, 'pierre@edoc.com', 'Pierre Nkodo', '123', 'Garoua, Cameroun', '0220000000', '1978-12-03', '0770000000'),
(4, 'alice@edoc.com', 'Alice Mballa', '123', 'Bafoussam, Cameroun', '0330000000', '1992-03-18', '0780000000'),
(5, 'bernard@edoc.com', 'Bernard Tchouta', '123', 'Maroua, Cameroun', '0440000000', '1988-07-30', '0790000000');

-- --------------------------------------------------------

--
-- Table structure for table `schedule`
--

DROP TABLE IF EXISTS `schedule`;
CREATE TABLE IF NOT EXISTS `schedule` (
  `scheduleid` int(11) NOT NULL AUTO_INCREMENT,
  `docid` int(11) DEFAULT NULL,
  `title` varchar(255) DEFAULT NULL,
  `scheduledate` date DEFAULT NULL,
  `scheduletime` time DEFAULT NULL,
  `start_time` TIME NOT NULL,
  `end_time` TIME NOT NULL,
  `nop` int(4) DEFAULT NULL,
  `slot_duration` INT DEFAULT 30,
  PRIMARY KEY (`scheduleid`),
  KEY `docid` (`docid`)
) ENGINE=InnoDB AUTO_INCREMENT=1001 DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `specialties`
--

DROP TABLE IF EXISTS `specialties`;
CREATE TABLE IF NOT EXISTS `specialties` (
  `id` int(2) NOT NULL,
  `sname` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

--
-- Dumping data for table `specialties`
--

INSERT INTO `specialties` (`id`, `sname`) VALUES
(1, 'Médecine d\'urgence et des accidents'),
(2, 'Allergologie'),
(3, 'Anesthésie'),
(4, 'Hématologie biologique'),
(5, 'Cardiologie'),
(6, 'Psychiatrie infantile'),
(7, 'Biologie clinique'),
(8, 'Chimie clinique'),
(9, 'Neurophysiologie clinique'),
(10, 'Radiologie clinique'),
(11, 'Chirurgie dentaire, orale et maxillo-faciale'),
(12, 'Dermato-vénéréologie'),
(13, 'Dermatologie'),
(14, 'Endocrinologie'),
(15, 'Chirurgie gastro-entérologique'),
(16, 'Gastro-entérologie'),
(17, 'Hématologie générale'),
(18, 'Médecine générale'),
(19, 'Chirurgie générale'),
(20, 'Gériatrie'),
(21, 'Immunologie'),
(22, 'Maladies infectieuses'),
(23, 'Médecine interne'),
(24, 'Médecine de laboratoire'),
(25, 'Chirurgie maxillo-faciale'),
(26, 'Microbiologie'),
(27, 'Néphrologie'),
(28, 'Neuro-psychiatrie'),
(29, 'Neurologie'),
(30, 'Neurochirurgie'),
(31, 'Médecine nucléaire'),
(32, 'Obstétrique et gynécologie'),
(33, 'Médecine du travail'),
(34, 'Ophtalmologie'),
(35, 'Orthopédie'),
(36, 'Oto-rhino-laryngologie'),
(37, 'Chirurgie pédiatrique'),
(38, 'Pédiatrie'),
(39, 'Pathologie'),
(40, 'Pharmacologie'),
(41, 'Médecine physique et réadaptation'),
(42, 'Chirurgie plastique'),
(43, 'Médecine podiatrique'),
(44, 'Chirurgie podiatrique'),
(45, 'Psychiatrie'),
(46, 'Santé publique et médecine préventive'),
(47, 'Radiologie'),
(48, 'Radiothérapie'),
(49, 'Médecine respiratoire'),
(50, 'Rhumatologie'),
(51, 'Stomatologie'),
(52, 'Chirurgie thoracique'),
(53, 'Médecine tropicale'),
(54, 'Urologie'),
(55, 'Chirurgie vasculaire'),
(56, 'Vénéréologie');

-- --------------------------------------------------------

--
-- Table structure for table `webuser`
--

DROP TABLE IF EXISTS `webuser`;
CREATE TABLE IF NOT EXISTS `webuser` (
  `email` varchar(255) NOT NULL,
  `usertype` char(1) DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

--
-- Dumping data for table `webuser`
--

INSERT INTO `webuser` (`email`, `usertype`) VALUES
('admin@edoc.com', 'a'),
('doctor@edoc.com', 'd'),
('dr.martin@edoc.com', 'd'),
('dr.ngono@edoc.com', 'd'),
('dr.kamga@edoc.com', 'd'),
('dr.ndongo@edoc.com', 'd'),
('patient@edoc.com', 'p'),
('emhashenudara@gmail.com', 'p'),
('pierre@edoc.com', 'p'),
('alice@edoc.com', 'p'),
('bernard@edoc.com', 'p');

-- --------------------------------------------------------

--
-- Table structure for table `prescriptions`
--

CREATE TABLE IF NOT EXISTS `prescriptions` (
    `prescription_id` INT AUTO_INCREMENT PRIMARY KEY,
    `patient_id` INT NOT NULL,
    `doctor_id` INT NOT NULL,
    `appointment_id` INT,
    `prescription_date` DATE NOT NULL,
    `medication_name` VARCHAR(255) NOT NULL,
    `dosage` VARCHAR(100) NOT NULL,
    `frequency` VARCHAR(100) NOT NULL,
    `duration` VARCHAR(100) NOT NULL,
    `instructions` TEXT,
    `status` ENUM('active', 'completed', 'cancelled') DEFAULT 'active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`patient_id`) REFERENCES `patient`(`pid`) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (`doctor_id`) REFERENCES `doctor`(`docid`) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (`appointment_id`) REFERENCES `appointment`(`appoid`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `medical_notes`
--

CREATE TABLE IF NOT EXISTS `medical_notes` (
    `note_id` INT AUTO_INCREMENT PRIMARY KEY,
    `patient_id` INT NOT NULL,
    `doctor_id` INT NOT NULL,
    `appointment_id` INT,
    `note_date` DATE NOT NULL,
    `note_type` ENUM('diagnosis', 'observation', 'treatment', 'follow_up') DEFAULT 'observation',
    `note_text` TEXT NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`patient_id`) REFERENCES `patient`(`pid`) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (`doctor_id`) REFERENCES `doctor`(`docid`) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (`appointment_id`) REFERENCES `appointment`(`appoid`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE IF NOT EXISTS notifications (
    notification_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id VARCHAR(255) NOT NULL, -- Changed from INT to VARCHAR to handle both integer IDs and email addresses
    user_type ENUM('patient', 'doctor', 'admin', 'all') NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('appointment', 'prescription', 'medical_note', 'system', 'reminder') DEFAULT 'system',
    related_id INT DEFAULT NULL,
    is_read TINYINT(1) DEFAULT 0,
    priority ENUM('low', 'medium', 'high') DEFAULT 'medium',
    expiry_date DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    read_at TIMESTAMP NULL DEFAULT NULL,
    INDEX idx_user (user_id, user_type),
    INDEX idx_read_status (is_read)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Sample data for current date appointments and schedules
--

-- Insert sample schedules for the current week
INSERT INTO `schedule` (`docid`, `title`, `scheduledate`, `scheduletime`, `start_time`, `end_time`, `nop`, `slot_duration`) VALUES
-- Today's schedules
(1, 'Consultation Générale', CURDATE(), '09:00:00', '09:00:00', '17:00:00', 15, 30),
(2, 'Cardiologie', CURDATE(), '08:00:00', '08:00:00', '16:00:00', 10, 45),
(3, 'Gynécologie', CURDATE(), '10:00:00', '10:00:00', '18:00:00', 12, 30),
(4, 'Dermatologie', CURDATE(), '09:30:00', '09:30:00', '16:30:00', 8, 40),
(5, 'Neurologie', CURDATE(), '08:30:00', '08:30:00', '15:30:00', 6, 60),

-- Tomorrow's schedules
(1, 'Consultation Générale', DATE_ADD(CURDATE(), INTERVAL 1 DAY), '09:00:00', '09:00:00', '17:00:00', 15, 30),
(2, 'Cardiologie', DATE_ADD(CURDATE(), INTERVAL 1 DAY), '08:00:00', '08:00:00', '16:00:00', 10, 45),
(3, 'Gynécologie', DATE_ADD(CURDATE(), INTERVAL 1 DAY), '10:00:00', '10:00:00', '18:00:00', 12, 30),
(4, 'Dermatologie', DATE_ADD(CURDATE(), INTERVAL 1 DAY), '09:30:00', '09:30:00', '16:30:00', 8, 40),
(5, 'Neurologie', DATE_ADD(CURDATE(), INTERVAL 1 DAY), '08:30:00', '08:30:00', '15:30:00', 6, 60),

-- Day after tomorrow
(1, 'Consultation Générale', DATE_ADD(CURDATE(), INTERVAL 2 DAY), '09:00:00', '09:00:00', '17:00:00', 15, 30),
(2, 'Cardiologie', DATE_ADD(CURDATE(), INTERVAL 2 DAY), '08:00:00', '08:00:00', '16:00:00', 10, 45),
(3, 'Gynécologie', DATE_ADD(CURDATE(), INTERVAL 2 DAY), '10:00:00', '10:00:00', '18:00:00', 12, 30),
(4, 'Dermatologie', DATE_ADD(CURDATE(), INTERVAL 2 DAY), '09:30:00', '09:30:00', '16:30:00', 8, 40),

-- Next week schedules
(1, 'Consultation Générale', DATE_ADD(CURDATE(), INTERVAL 7 DAY), '09:00:00', '09:00:00', '17:00:00', 15, 30),
(2, 'Cardiologie', DATE_ADD(CURDATE(), INTERVAL 7 DAY), '08:00:00', '08:00:00', '16:00:00', 10, 45),
(3, 'Gynécologie', DATE_ADD(CURDATE(), INTERVAL 7 DAY), '10:00:00', '10:00:00', '18:00:00', 12, 30);

-- Insert sample appointments for today and upcoming days
INSERT INTO `appointment` (`pid`, `apponum`, `scheduleid`, `appodate`, `start_time`, `end_time`, `status`) VALUES
-- Today's appointments (will get IDs 1-8)
(1, 1, 1, CURDATE(), '09:00:00', '09:30:00', 'scheduled'),
(2, 2, 1, CURDATE(), '10:00:00', '10:30:00', 'scheduled'),
(3, 3, 1, CURDATE(), '11:00:00', '11:30:00', 'scheduled'),
(4, 1, 2, CURDATE(), '08:00:00', '08:45:00', 'scheduled'),
(5, 2, 2, CURDATE(), '09:00:00', '09:45:00', 'scheduled'),
(1, 1, 3, CURDATE(), '11:00:00', '11:30:00', 'scheduled'),
(2, 1, 4, CURDATE(), '09:30:00', '10:10:00', 'scheduled'),
(3, 1, 5, CURDATE(), '08:30:00', '09:30:00', 'scheduled'),

-- Tomorrow's appointments (will get IDs 9-12)
(2, 4, 6, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '11:00:00', '11:30:00', 'scheduled'),
(3, 2, 7, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '09:00:00', '09:45:00', 'scheduled'),
(4, 3, 6, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '12:00:00', '12:30:00', 'scheduled'),
(5, 1, 8, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '09:30:00', '10:10:00', 'scheduled'),

-- Day after tomorrow appointments (will get IDs 13-15)
(1, 1, 9, DATE_ADD(CURDATE(), INTERVAL 2 DAY), '09:00:00', '09:30:00', 'scheduled'),
(2, 1, 10, DATE_ADD(CURDATE(), INTERVAL 2 DAY), '08:00:00', '08:45:00', 'scheduled'),
(3, 2, 9, DATE_ADD(CURDATE(), INTERVAL 2 DAY), '10:00:00', '10:30:00', 'scheduled'),

-- Some completed and cancelled appointments for testing (will get IDs 16-18)
(4, 4, 1, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '14:00:00', '14:30:00', 'completed'),
(5, 5, 1, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '15:00:00', '15:30:00', 'completed'),
(1, 6, 1, DATE_SUB(CURDATE(), INTERVAL 2 DAY), '16:00:00', '16:30:00', 'cancelled');

-- Insert sample prescriptions (using valid appointment IDs from above)
INSERT INTO `prescriptions` (`patient_id`, `doctor_id`, `appointment_id`, `prescription_date`, `medication_name`, `dosage`, `frequency`, `duration`, `instructions`, `status`) VALUES
(1, 1, 1, CURDATE(), 'Paracétamol', '500mg', '3 fois par jour', '5 jours', 'Prendre après les repas', 'active'),
(2, 2, 4, CURDATE(), 'Amoxicilline', '1g', '2 fois par jour', '7 jours', 'Prendre avec un grand verre d''eau', 'active'),
(3, 3, 8, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'Ibuprofène', '400mg', '2 fois par jour', '3 jours', 'En cas de douleur seulement', 'completed');

-- Insert sample medical notes
INSERT INTO `medical_notes` (`patient_id`, `doctor_id`, `appointment_id`, `note_date`, `note_type`, `note_text`) VALUES
(1, 1, 1, CURDATE(), 'diagnosis', 'Patient présente des symptômes de fièvre et maux de tête. Température: 38.5°C.'),
(2, 2, 4, CURDATE(), 'treatment', 'Traitement antibiotique prescrit pour infection bactérienne suspectée.'),
(3, 3, 8, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'follow_up', 'Contrôle dans 2 semaines pour évaluation du traitement.');

-- Insert sample notifications (separated by user type)
-- Patient notifications
INSERT INTO `notifications` (`user_id`, `user_type`, `title`, `message`, `type`, `related_id`, `priority`) VALUES
('1', 'patient', 'Rendez-vous confirmé', 'Votre rendez-vous avec Dr. Jean Dupont est confirmé pour aujourd''hui à 09:00.', 'appointment', 1, 'medium'),
('1', 'patient', 'Ordonnance disponible', 'Votre ordonnance est prête à être récupérée.', 'prescription', 1, 'medium'),
('2', 'patient', 'Rappel de rendez-vous', 'Vous avez un rendez-vous demain à 08:00 avec Dr. Martin Ngassa.', 'reminder', 4, 'low'),
('2', 'patient', 'Note médicale ajoutée', 'Le Dr. Martin Ngassa a ajouté une nouvelle note à votre dossier médical.', 'medical_note', NULL, 'medium'),
('3', 'patient', 'Rendez-vous annulé', 'Votre rendez-vous du 15/06/2022 a été annulé.', 'appointment', 16, 'high'),
('4', 'patient', 'Rappel de consultation', 'N''oubliez pas votre consultation de suivi dans 3 jours.', 'reminder', NULL, 'low'),
('5', 'patient', 'Prescription renouvelée', 'Votre prescription a été renouvelée pour 30 jours supplémentaires.', 'prescription', 3, 'medium');

-- Doctor notifications
INSERT INTO `notifications` (`user_id`, `user_type`, `title`, `message`, `type`, `related_id`, `priority`) VALUES
('1', 'doctor', 'Nouveau rendez-vous', 'Marie Mbarga a pris rendez-vous pour aujourd''hui à 09:00.', 'appointment', 1, 'low'),
('1', 'doctor', 'Consultation à venir', 'Vous avez une consultation avec Pierre Nkodo dans 15 minutes.', 'reminder', 3, 'medium'),
('2', 'doctor', 'Patient en attente', 'Hashen Udara est en salle d''attente pour son rendez-vous de 08:00.', 'appointment', 4, 'low'),
('2', 'doctor', 'Prescription à signer', 'Une prescription nécessite votre signature électronique.', 'prescription', 2, 'medium'),
('3', 'doctor', 'Annulation de rendez-vous', 'Bernard Tchouta a annulé son rendez-vous de demain.', 'appointment', 8, 'low'),
('4', 'doctor', 'Nouvelle demande de rendez-vous', 'Une nouvelle demande de rendez-vous en dermatologie a été reçue.', 'appointment', NULL, 'low'),
('5', 'doctor', 'Rappel de réunion', 'Réunion du personnel médical demain à 14:00 dans la salle de conférence.', 'system', NULL, 'medium');

-- Admin notifications
INSERT INTO `notifications` (`user_id`, `user_type`, `title`, `message`, `type`, `related_id`, `priority`) VALUES
('admin@edoc.com', 'admin', 'Système mis à jour', 'Le système a été mis à jour avec de nouvelles fonctionnalités.', 'system', NULL, 'low'),
('admin@edoc.com', 'admin', 'Rapport mensuel', 'Le rapport d''activité du mois est disponible dans votre espace.', 'system', NULL, 'medium'),
('admin@edoc.com', 'admin', 'Nouveau médecin inscrit', 'Un nouveau médecin s''est inscrit sur la plateforme et attend validation.', 'system', NULL, 'high');

-- General notifications for all users
INSERT INTO `notifications` (`user_id`, `user_type`, `title`, `message`, `type`, `related_id`, `priority`) VALUES
('all', 'all', 'Maintenance planifiée', 'Une maintenance système est prévue ce weekend. Le système pourrait être indisponible pendant 2 heures.', 'system', NULL, 'medium'),
('all', 'all', 'Nouvelles fonctionnalités', 'Découvrez les nouvelles fonctionnalités ajoutées à la plateforme eDoc.', 'system', NULL, 'low'),
('all', 'all', 'Fermeture exceptionnelle', 'La clinique sera exceptionnellement fermée le vendredi 30 juin pour formation du personnel.', 'system', NULL, 'high');

-- --------------------------------------------------------

--
-- Create a view for available time slots
--

CREATE OR REPLACE VIEW available_time_slots AS
SELECT 
    s.scheduleid,
    s.docid,
    d.docname,
    s.scheduledate,
    s.start_time AS schedule_start,
    s.end_time AS schedule_end,
    s.slot_duration,
    TIME_FORMAT(s.start_time, '%H:%i') AS slot_start,
    TIME_FORMAT(ADDTIME(s.start_time, SEC_TO_TIME(s.slot_duration * 60)), '%H:%i') AS slot_end,
    s.nop - COALESCE(COUNT(a.appoid), 0) AS available_slots,
    s.nop AS total_slots
FROM 
    schedule s
JOIN
    doctor d ON s.docid = d.docid
LEFT JOIN 
    appointment a ON s.scheduleid = a.scheduleid 
    AND a.appodate = s.scheduledate
    AND a.start_time BETWEEN s.start_time AND s.end_time
WHERE 
    s.scheduledate >= CURDATE()
    AND s.scheduledate <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)
GROUP BY 
    s.scheduleid, s.scheduledate, s.start_time, s.end_time, s.slot_duration
HAVING 
    available_slots > 0
ORDER BY 
    s.scheduledate, s.start_time;

-- --------------------------------------------------------

--
-- Create a view for doctor appointments
--

CREATE OR REPLACE VIEW doctor_appointments AS
SELECT 
    a.appoid,
    a.pid,
    p.pname as patient_name,
    p.ptel as patient_phone,
    a.apponum,
    a.scheduleid,
    s.docid,
    d.docname,
    s.title as session_title,
    a.appodate,
    a.start_time,
    a.end_time,
    a.status,
    a.call_started,
    a.call_start_time
FROM 
    appointment a
JOIN 
    patient p ON a.pid = p.pid
JOIN 
    schedule s ON a.scheduleid = s.scheduleid
JOIN 
    doctor d ON s.docid = d.docid
ORDER BY 
    a.appodate DESC, a.start_time DESC;

-- --------------------------------------------------------

--
-- Create a view for patient appointments
--

CREATE OR REPLACE VIEW patient_appointments AS
SELECT 
    a.appoid,
    a.pid,
    a.apponum,
    a.scheduleid,
    s.docid,
    d.docname,
    d.specialties,
    spec.sname as specialty_name,
    s.title as session_title,
    a.appodate,
    a.start_time,
    a.end_time,
    a.status,
    a.call_started,
    a.call_start_time
FROM 
    appointment a
JOIN 
    schedule s ON a.scheduleid = s.scheduleid
JOIN 
    doctor d ON s.docid = d.docid
JOIN
    specialties spec ON d.specialties = spec.id
ORDER BY 
    a.appodate DESC, a.start_time DESC;

-- --------------------------------------------------------

--
-- Create a stored procedure for booking appointments
--

DELIMITER //

CREATE PROCEDURE BookAppointment(
    IN p_patient_id INT,
    IN p_schedule_id INT,
    IN p_desired_time TIME
)
BEGIN
    DECLARE v_available_slots INT;
    DECLARE v_next_apponum INT;
    DECLARE v_schedule_date DATE;
    DECLARE v_slot_duration INT;
    DECLARE v_start_time TIME;
    DECLARE v_end_time TIME;
    DECLARE v_total_slots INT;
    
    -- Get schedule details
    SELECT scheduledate, slot_duration, start_time, end_time, nop
    INTO v_schedule_date, v_slot_duration, v_start_time, v_end_time, v_total_slots
    FROM schedule 
    WHERE scheduleid = p_schedule_id;
    
    -- Check if desired time is within schedule hours
    IF p_desired_time < v_start_time OR ADDTIME(p_desired_time, SEC_TO_TIME(v_slot_duration * 60)) > v_end_time THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Desired time is outside schedule hours';
    END IF;
    
    -- Check available slots for the desired time
    SELECT COUNT(*) INTO v_available_slots
    FROM appointment 
    WHERE scheduleid = p_schedule_id 
    AND appodate = v_schedule_date
    AND start_time = p_desired_time;
    
    IF v_available_slots >= v_total_slots THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No available slots for the desired time';
    END IF;
    
    -- Get next appointment number
    SELECT COALESCE(MAX(apponum), 0) + 1 INTO v_next_apponum
    FROM appointment 
    WHERE scheduleid = p_schedule_id 
    AND appodate = v_schedule_date;
    
    -- Insert the appointment
    INSERT INTO appointment (pid, apponum, scheduleid, appodate, start_time, end_time, status)
    VALUES (
        p_patient_id, 
        v_next_apponum, 
        p_schedule_id, 
        v_schedule_date, 
        p_desired_time, 
        ADDTIME(p_desired_time, SEC_TO_TIME(v_slot_duration * 60)), 
        'scheduled'
    );
    
    SELECT LAST_INSERT_ID() AS new_appointment_id;
END //

DELIMITER ;

-- --------------------------------------------------------

--
-- Create a function to check appointment availability
--

DELIMITER //

CREATE FUNCTION CheckAppointmentAvailability(
    p_schedule_id INT,
    p_desired_time TIME
) RETURNS BOOLEAN
READS SQL DATA
DETERMINISTIC
BEGIN
    DECLARE v_available_slots INT;
    DECLARE v_total_slots INT;
    DECLARE v_schedule_date DATE;
    
    -- Get schedule details
    SELECT scheduledate, nop INTO v_schedule_date, v_total_slots
    FROM schedule WHERE scheduleid = p_schedule_id;
    
    -- Count existing appointments for this time slot
    SELECT COUNT(*) INTO v_available_slots
    FROM appointment 
    WHERE scheduleid = p_schedule_id 
    AND appodate = v_schedule_date
    AND start_time = p_desired_time;
    
    RETURN v_available_slots < v_total_slots;
END //

DELIMITER ;

-- --------------------------------------------------------

--
-- Create a trigger to update appointment status after call ends
--

DELIMITER //

CREATE TRIGGER after_call_end
AFTER UPDATE ON appointment
FOR EACH ROW
BEGIN
    IF OLD.call_started = 1 AND NEW.call_started = 0 THEN
        -- If call was started and now ended, update status to completed
        UPDATE appointment 
        SET status = 'completed' 
        WHERE appoid = NEW.appoid 
        AND status = 'in-progress';
        
        -- Create a notification for the patient
        INSERT INTO notifications (user_id, user_type, title, message, type, related_id)
        SELECT 
            pid, 
            'patient', 
            'Consultation terminée', 
            CONCAT('Votre consultation avec le Dr. ', 
                   (SELECT docname FROM doctor WHERE docid = 
                    (SELECT docid FROM schedule WHERE scheduleid = NEW.scheduleid)),
                   ' est maintenant terminée.'),
            'appointment',
            NEW.appoid
        FROM appointment 
        WHERE appoid = NEW.appoid;
    END IF;
END //

DELIMITER ;

-- --------------------------------------------------------

--
-- Create a trigger to prevent double booking
--

DELIMITER //

CREATE TRIGGER prevent_double_booking
BEFORE INSERT ON appointment
FOR EACH ROW
BEGIN
    DECLARE existing_count INT;
    
    -- Check if patient already has an appointment at this time
    SELECT COUNT(*) INTO existing_count
    FROM appointment 
    WHERE pid = NEW.pid 
    AND appodate = NEW.appodate 
    AND (
        (NEW.start_time BETWEEN start_time AND end_time) OR
        (NEW.end_time BETWEEN start_time AND end_time) OR
        (start_time BETWEEN NEW.start_time AND NEW.end_time)
    );
    
    IF existing_count > 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Patient already has an appointment at this time';
    END IF;
END //

DELIMITER ;

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;