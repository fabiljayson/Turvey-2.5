<?php
session_start();

if(isset($_SESSION["user"])){
    if(($_SESSION["user"])=="" or $_SESSION['usertype']!='d'){
        header("location: ../login.php");
        exit();
    }else{
        $useremail=$_SESSION["user"];
    }
}else{
    header("location: ../login.php");
    exit();
}

// Set Cameroon timezone
date_default_timezone_set('Africa/Douala');

include("../connection.php");

// Get doctor info using prepared statement
$sqlmain = "SELECT * FROM doctor WHERE docemail = ?";
$stmt = $database->prepare($sqlmain);
$stmt->bind_param("s", $useremail);
$stmt->execute();
$userrow = $stmt->get_result();
$userfetch = $userrow->fetch_assoc();
$userid = $userfetch["docid"];
$username = $userfetch["docname"];
$stmt->close();

// Get schedule count using prepared statement
$list110_stmt = $database->prepare("SELECT * FROM schedule WHERE docid = ?");
$list110_stmt->bind_param("i", $userid);
$list110_stmt->execute();
$list110 = $list110_stmt->get_result();
$list110_stmt->close();

// Handle filter
$filter_date = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['filter']) && !empty($_POST['sheduledate'])) {
    $filter_date = filter_var($_POST['sheduledate'], FILTER_SANITIZE_STRING);
}

// Build main query
$sqlmain = "SELECT schedule.scheduleid, schedule.title, doctor.docname, schedule.scheduledate, schedule.scheduletime, schedule.nop 
            FROM schedule 
            INNER JOIN doctor ON schedule.docid = doctor.docid 
            WHERE doctor.docid = ?";
            
$params = array($userid);
$types = "i";

if (!empty($filter_date)) {
    $sqlmain .= " AND schedule.scheduledate = ?";
    $params[] = $filter_date;
    $types .= "s";
}

$stmt_main = $database->prepare($sqlmain);
if ($types === "i") {
    $stmt_main->bind_param($types, $params[0]);
} else {
    $stmt_main->bind_param($types, ...$params);
}
$stmt_main->execute();
$result = $stmt_main->get_result();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../css/animations.css">  
    <link rel="stylesheet" href="../css/main.css">  
    <link rel="stylesheet" href="../css/admin.css">
        
<title>Sessions</title>
<style>
    .popup{
        animation: transitionIn-Y-bottom 0.5s;
    }
    .sub-table{
        animation: transitionIn-Y-bottom 0.5s;
    }
</style>
</head>
<body>
 <div class="container">
     <div class="menu">
     <table class="menu-container" border="0">
             <tr>
                 <td style="padding:10px" colspan="2">
                     <table border="0" class="profile-container">
                         <tr>
                             <td width="30%" style="padding-left:20px" >
                                 <img src="../img/user.png" alt="" width="100%" style="border-radius:50%">
                             </td>
                             <td style="padding:0px;margin:0px;">
                                 <p class="profile-title"><?php echo htmlspecialchars(substr($username,0,13))  ?>..</p>
                                 <p class="profile-subtitle"><?php echo htmlspecialchars(substr($useremail,0,22))  ?></p>
                             </td>
                         </tr>
                         <tr>
                             <td colspan="2">
                                 <a href="../logout.php" ><input type="button" value="Se déconnecter" class="logout-btn btn-primary-soft btn"></a>
                             </td>
                         </tr>
                     </table>
                 </td>
             </tr>
             <tr class="menu-row" >
                 <td class="menu-btn menu-icon-dashbord " >
                     <a href="index.php" class="non-style-link-menu"><div><p class="menu-text">Tableau de bord</p></div></a>
                 </td>
             </tr>
             <tr class="menu-row">
                 <td class="menu-btn menu-icon-appoinment  ">
                     <a href="appointment.php" class="non-style-link-menu"><div><p class="menu-text">Mes Rendez-vous</p></div></a>
                 </td>
             </tr>
             
             <tr class="menu-row" >
                 <td class="menu-btn menu-icon-session menu-active menu-icon-session-active">
                     <a href="schedule.php" class="non-style-link-menu non-style-link-menu-active"><div><p class="menu-text">Mes Séances</p></div></a>
                 </td>
             </tr>
             <tr class="menu-row" >
                 <td class="menu-btn menu-icon-patient">
                     <a href="patient.php" class="non-style-link-menu"><div><p class="menu-text">Mes Patients</p></div></a>
                 </td>
             </tr>
                             <!-- NEW: Create Prescription Option -->
                <tr class="menu-row">
                    <td class="menu-btn menu-icon-prescription">
                        <a href="create_prescription.php" class="non-style-link-menu"><div><p class="menu-text">Créer une Ordonnance</p></div></a>
                    </td>
                </tr>
                
                <!-- UPDATED: Medical Record Option -->
                <tr class="menu-row">
                    <td class="menu-btn menu-icon-medical-record">
                        <a href="medical_record.php" class="non-style-link-menu"><div><p class="menu-text">Dossier Médical</p></div></a>
                    </td>
                </tr>
             <tr class="menu-row" >
                 <td class="menu-btn menu-icon-settings">
                     <a href="settings.php" class="non-style-link-menu"><div><p class="menu-text">Paramètres</p></div></a>
                 </td>
             </tr>
             
         </table>
        </div>
        <div class="dash-body">
            <table border="0" width="100%" style=" border-spacing: 0;margin:0;padding:0;margin-top:25px; ">
                <tr >
                    <td width="13%" >
                    <a href="schedule.php" ><button  class="login-btn btn-primary-soft btn btn-icon-back"  style="padding-top:11px;padding-bottom:11px;margin-left:20px;width:125px"><font class="tn-in-text">Retour</font></button></a>
                    </td>
                    <td>
                        <p style="font-size: 23px;padding-left:12px;font-weight: 600;">Mes Séances</p>
                                           
                    </td>
                    <td width="15%">
                        <p style="font-size: 14px;color: rgb(119, 119, 119);padding: 0;margin: 0;text-align: right;">
                            Date d'aujourd'hui
                        </p>
                        <p class="heading-sub12" style="padding: 0;margin: 0;">
                            <?php 
                        $today = date('Y-m-d');
                        echo htmlspecialchars($today);
                        ?>
                        </p>
                    </td>
                    <td width="10%">
                        <button  class="btn-label"  style="display: flex;justify-content: center;align-items: center;"><img src="../img/calendar.svg" width="100%"></button>
                    </td>
                </tr>
                <tr>
                    <td colspan="4" style="padding-top:10px;width: 100%;" >
                        <p class="heading-main12" style="margin-left: 45px;font-size:18px;color:rgb(49, 49, 49)">Mes Séances (<?php echo htmlspecialchars($list110->num_rows); ?>) </p>
                    </td>
                </tr>
                <tr>
                    <td colspan="4" style="padding-top:0px;width: 100%;" >
                        <center>
                        <table class="filter-container" border="0" >
                        <tr>
                           <td width="10%"></td> 
                        <td width="5%" style="text-align: center;">
                        Date:
                        </td>
                        <td width="30%">
                        <form action="" method="post">
                            <input type="date" name="sheduledate" id="date" class="input-text filter-container-items" style="margin: 0;width: 95%;" value="<?php echo htmlspecialchars($filter_date); ?>">
                        </td>
                        <td width="12%">
                            <input type="submit"  name="filter" value=" Filtrer" class=" btn-primary-soft btn button-icon btn-filter"  style="padding: 15px; margin :0;width:100%">
                        </form>
                        </td>
                    </tr>
                        </table>
                        </center>
                    </td>
                </tr>
                <tr>
                   <td colspan="4">
                       <center>
                        <div class="abc scroll">
                        <table width="93%" class="sub-table scrolldown" border="0">
                        <thead>
                        <tr>
                                <th class="table-headin">Titre de la séance</th>
                                <th class="table-headin">Date et heure prévues</th>
                                <th class="table-headin">Nombre max de réservations</th>
                                <th class="table-headin">Événements</th>
                        </tr>
                        </thead>
                        <tbody>
                            <?php
                                if($result->num_rows==0){
                                    echo '<tr>
                                    <td colspan="4">
                                    <br><br><br><br>
                                    <center>
                                    <img src="../img/notfound.svg" width="25%">
                                    <br>
                                    <p class="heading-main12" style="margin-left: 45px;font-size:20px;color:rgb(49, 49, 49)">Nous navons rien trouvé correspondant à vos mots-clés !</p>
                                    <a href="schedule.php" class="non-style-link"><button type="button" class="login-btn btn-primary-soft btn" style="display: flex;justify-content: center;align-items: center;margin-left:20px;">&nbsp; Afficher toutes les séances &nbsp;</button></a>
                                    </center>
                                    <br><br><br><br>
                                    </td>
                                    </tr>';
                                }
                                else{
                                for ( $x=0; $x<$result->num_rows;$x++){
                                    $row=$result->fetch_assoc();
                                    $scheduleid=$row["scheduleid"];
                                    $title=$row["title"];
                                    $docname=$row["docname"];
                                    $scheduledate=$row["scheduledate"];
                                    $scheduletime=$row["scheduletime"];
                                    $nop=$row["nop"];
                                    echo '<tr>
                                        <td> &nbsp;'.htmlspecialchars(substr($title,0,30)).'</td>
                                        <td style="text-align:center;">'.htmlspecialchars(substr($scheduledate,0,10)).' '.htmlspecialchars(substr($scheduletime,0,5)).'</td>
                                        <td style="text-align:center;">'.htmlspecialchars($nop).'</td>
                                        <td>
                                        <div style="display:flex;justify-content: center;">
                                        <a href="?action=view&id='.$scheduleid.'" class="non-style-link"><button  class="btn-primary-soft btn button-icon btn-view"  style="padding-left: 40px;padding-top: 12px;padding-bottom: 12px;margin-top: 10px;"><font class="tn-in-text">Afficher</font></button></a>
                                       &nbsp;&nbsp;&nbsp;
                                       <a href="?action=drop&id='.$scheduleid.'&name='.urlencode($title).'" class="non-style-link"><button  class="btn-primary-soft btn button-icon btn-delete"  style="padding-left: 40px;padding-top: 12px;padding-bottom: 12px;margin-top: 10px;"><font class="tn-in-text">Annuler la séance</font></button></a>
                                        </div>
                                        </td>
                                    </tr>';
                                }
                            }
                            ?>
                            </tbody>
                        </table>
                        </div>
                        </center>
                   </td> 
                </tr>
            </table>
        </div>
    </div>
    <?php
    if($_GET){
        $id=filter_var($_GET["id"], FILTER_VALIDATE_INT);
        $action=filter_var($_GET["action"], FILTER_SANITIZE_STRING);
        
        if($id === false || $action === false) {
            // Invalid parameters, do nothing
        } else if($action=='drop'){
            $nameget=filter_var($_GET["name"], FILTER_SANITIZE_STRING);
            echo '
            <div id="popup1" class="overlay">
                    <div class="popup">
                    <center>
                        <h2>Êtes-vous sûr ?</h2>
                        <a class="close" href="schedule.php">&times;</a>
                        <div class="content">
                            Voulez-vous supprimer cet enregistrement<br>('.htmlspecialchars(substr($nameget,0,40)).').
                        </div>
                        <div style="display: flex;justify-content: center;">
                        <a href="delete-session.php?id='.$id.'" class="non-style-link"><button  class="btn-primary btn"  style="display: flex;justify-content: center;align-items: center;margin:10px;padding:10px;"><font class="tn-in-text">&nbsp;Oui&nbsp;</font></button></a>&nbsp;&nbsp;&nbsp;
                        <a href="schedule.php" class="non-style-link"><button  class="btn-primary btn"  style="display: flex;justify-content: center;align-items: center;margin:10px;padding:10px;"><font class="tn-in-text">&nbsp;&nbsp;Non&nbsp;&nbsp;</font></button></a>
                        </div>
                    </center>
            </div>
            </div>
            '; 
        }elseif($action=='view'){
            // Verify the doctor owns this schedule
            $sql_check = "SELECT schedule.scheduleid FROM schedule INNER JOIN doctor ON schedule.docid=doctor.docid WHERE schedule.scheduleid=? AND doctor.docid=?";
            $stmt_check = $database->prepare($sql_check);
            $stmt_check->bind_param("ii", $id, $userid);
            $stmt_check->execute();
            $check_result = $stmt_check->get_result();
            
            if($check_result->num_rows == 0) {
                echo '<div id="popup1" class="overlay">
                    <div class="popup">
                    <center>
                        <h2>Accès refusé</h2>
                        <a class="close" href="schedule.php">&times;</a>
                        <div class="content">
                            You do not have access to this session.
                        </div>
                    </center>
                </div>
                </div>';
            } else {
                $sqlmain= "SELECT schedule.scheduleid,schedule.title,doctor.docname,schedule.scheduledate,schedule.scheduletime,schedule.nop FROM schedule INNER JOIN doctor ON schedule.docid=doctor.docid WHERE schedule.scheduleid=?";
                $stmt = $database->prepare($sqlmain);
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $result= $stmt->get_result();
                $row=$result->fetch_assoc();
                $docname=$row["docname"];
                $scheduleid=$row["scheduleid"];
                $title=$row["title"];
                $scheduledate=$row["scheduledate"];
                $scheduletime=$row["scheduletime"];
                $nop=$row['nop'];
                $stmt->close();

                $sqlmain12= "SELECT * FROM appointment INNER JOIN patient ON patient.pid=appointment.pid INNER JOIN schedule ON schedule.scheduleid=appointment.scheduleid WHERE schedule.scheduleid=?";
                $stmt12 = $database->prepare($sqlmain12);
                $stmt12->bind_param("i", $id);
                $stmt12->execute();
                $result12= $stmt12->get_result();
                
                echo '
                <div id="popup1" class="overlay">
                        <div class="popup" style="width: 70%;">
                        <center>
                            <h2></h2>
                            <a class="close" href="schedule.php">&times;</a>
                            <div class="content"></div>
                            <div class="abc scroll" style="display: flex;justify-content: center;">
                            <table width="80%" class="sub-table scrolldown add-doc-form-container" border="0">
                            
                                <tr>
                                    <td>
                                        <p style="padding: 0;margin: 0;text-align: left;font-size: 25px;font-weight: 500;">Détails de la vue.</p><br><br>
                                    </td>
                                </tr>
                                
                                <tr>
                                    <td class="label-td" colspan="2">
                                        <label for="name" class="form-label">Titre de la séance : </label>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="label-td" colspan="2">
                                        '.htmlspecialchars($title).'<br><br>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="label-td" colspan="2">
                                        <label for="Email" class="form-label">Médecin de cette séance : </label>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="label-td" colspan="2">
                                    '.htmlspecialchars($docname).'<br><br>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="label-td" colspan="2">
                                        <label for="nic" class="form-label">Date prévue : </label>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="label-td" colspan="2">
                                    '.htmlspecialchars($scheduledate).'<br><br>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="label-td" colspan="2">
                                        <label for="Tele" class="form-label">Heure prévue : </label>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="label-td" colspan="2">
                                    '.htmlspecialchars($scheduletime).'<br><br>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="label-td" colspan="2">
                                        <label for="spec" class="form-label"><b>Patients déjà inscrits pour cette séance :</b> ('.$result12->num_rows."/".htmlspecialchars($nop).')</label>
                                        <br><br>
                                    </td>
                                </tr>

                                <tr>
                                <td colspan="4">
                                    <center>
                                     <div class="abc scroll">
                                     <table width="100%" class="sub-table scrolldown" border="0">
                                     <thead>
                                     <tr>   
                                             <th class="table-headin">
                                                 ID du patient
                                             </th>
                                             <th class="table-headin">
                                                 Nom du patient
                                             </th>
                                             <th class="table-headin">
                                                 Numéro de rendez-vous
                                             </th>
                                             <th class="table-headin">
                                                 Téléphone du patient
                                             </th>
                                     </thead>
                                     <tbody>';
                                             
                                             if($result12->num_rows==0){
                                                 echo '<tr>
                                                 <td colspan="4">
                                                 <br><br><br><br>
                                                 <center>
                                                 <img src="../img/notfound.svg" width="25%">
                                                 <br>
                                                 <p class="heading-main12" style="margin-left: 45px;font-size:20px;color:rgb(49, 49, 49)">Nous navons rien trouvé correspondant à vos mots-clés !</p>
                                                 <a class="non-style-link" href="appointment.php"><button class="login-btn btn-primary-soft btn"  style="display: flex;justify-content: center;align-items: center;margin-left:20px;">&nbsp; Afficher tous les rendez-vous &nbsp;</button>
                                                 </a>
                                                 </center>
                                                 <br><br><br><br>
                                                 </td>
                                                 </tr>';
                                             }
                                             else{
                                             for ( $x=0; $x<$result12->num_rows;$x++){
                                                 $row=$result12->fetch_assoc();
                                                 $apponum=$row["apponum"];
                                                 $pid=$row["pid"];
                                                 $pname=$row["pname"];
                                                 $ptel=$row["ptel"];
                                                 
                                                 echo '<tr style="text-align:center;">
                                                    <td>'.htmlspecialchars(substr($pid,0,15)).'</td>
                                                     <td style="font-weight:600;padding:25px">'.
                                                     htmlspecialchars(substr($pname,0,25))
                                                     .'</td>
                                                     <td style="text-align:center;font-size:23px;font-weight:500; color: var(--btnnicetext);">
                                                     '.htmlspecialchars($apponum).'
                                                     </td>
                                                     <td>
                                                     '.htmlspecialchars(substr($ptel,0,25)).'
                                                     </td>
                                                 </tr>';
                                             }
                                         }
                                           
                                        echo '</tbody>
                                     </table>
                                     </div>
                                     </center>
                                </td> 
                             </tr>

                            </table>
                            </div>
                        </center>
                        <br><br>
                </div>
                </div>
                ';  
            }
            $stmt12->close();
            $stmt_check->close();
        }
    }
    $stmt_main->close();
    ?>
    </div>

</body>
</html>