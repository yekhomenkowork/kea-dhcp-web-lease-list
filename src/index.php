<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="refresh" content="300">
    <title>Kea DHCP Leases</title>

    <link rel="stylesheet" href="css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<?php
$tz = getenv('TIMEZONE') ?: 'Europe/Kyiv';
date_default_timezone_set($tz);
?>

<div class="container">
    
    <div class="header-row">
        <h2>
            <svg class="icon" style="color: #0056b3; vertical-align: -0.125em;" viewBox="0 0 512 512" xmlns="http://www.w3.org/2000/svg">
                <path d="M64 144a48 48 0 1 0 0-96 48 48 0 1 0 0 96zM192 64c-17.7 0-32 14.3-32 32s14.3 32 32 32H480c17.7 0 32-14.3 32-32s-14.3-32-32-32H192zm0 160c-17.7 0-32 14.3-32 32s14.3 32 32 32H480c17.7 0 32-14.3 32-32s-14.3-32-32-32H192zm0 160c-17.7 0-32 14.3-32 32s14.3 32 32 32H480c17.7 0 32-14.3 32-32s-14.3-32-32-32H192zM64 352a48 48 0 1 0 0-96 48 48 0 1 0 0 96zm48 112a48 48 0 1 0 -96 0 48 48 0 1 0 96 0z"/>
            </svg>
            Список клієнтів DHCP (Kea)
        </h2>

        <div class="user-info">
            <svg class="icon" viewBox="0 0 448 512" xmlns="http://www.w3.org/2000/svg">
                <path d="M224 256A128 128 0 1 0 224 0a128 128 0 1 0 0 256zm-45.7 48C79.8 304 0 383.8 0 482.3C0 498.7 13.3 512 29.7 512H418.3c16.4 0 29.7-13.3 29.7-29.7C448 383.8 368.2 304 269.7 304H178.3z"/>
            </svg>
            <span><?php echo $_SERVER['REMOTE_USER'] ?? 'Guest'; ?></span>
        </div>
    </div>

    <div class="toolbar">
        
        <div class="toolbar-group">
            <label for="subnetFilter">Підмережа:</label>
            <div id="subnetFilterContainer"></div>
        </div>

        <div class="toolbar-group">
            <label for="globalSearch">Пошук:</label>
            <input type="text" id="globalSearch" placeholder="IP, MAC або ім'я...">
        </div>

        <div id="lengthContainer" class="toolbar-group"></div>

        <div class="spacer"></div>

        <div class="meta-info">
            <span style="display: flex; align-items: center; gap: 6px;">
                <svg class="icon" style="opacity: 0.7;" viewBox="0 0 512 512" xmlns="http://www.w3.org/2000/svg"><path d="M256 0a256 256 0 1 1 0 512A256 256 0 1 1 256 0zM232 120V256c0 8 4 15.5 10.7 20l96 64c11 7.4 25.9 4.4 33.3-6.7s4.4-25.9-6.7-33.3L280 243.2V120c0-13.3-10.7-24-24-24s-24 10.7-24 24z"/></svg>
                <b style="font-family: monospace; font-size: 1.1em;"><?php echo date('H:i:s'); ?></b>
            </span>
            <button class="refresh-btn" onclick="window.location.reload();" title="Оновити зараз">
                <svg class="icon" viewBox="0 0 512 512" xmlns="http://www.w3.org/2000/svg"><path d="M142.9 142.9c-17.5 17.5-30.1 38-37.8 59.8c-5.9 16.7-24.2 25.4-40.8 19.5s-25.4-24.2-19.5-40.8C55.3 149.1 73.2 118 97.6 93.6c87.3-87.3 228.7-87.5 315.8-1L455 51.6c6.4-6.4 15-9.6 23.6-9.6c17.7 0 32 14.3 32 32V192c0 17.7-14.3 32-32 32H336c-17.7 0-32-14.3-32-32c0-8.5 3.4-16.6 9.4-22.6l45.4-45.4c-62.5-62.5-163.8-62.5-226.3 0zm-31.9 233c-6.4 6.4-15 9.6-23.6 9.6c-17.7 0-32-14.3-32-32V208c0-17.7 14.3-32 32-32h142.5c17.7 0 32 14.3 32 32c0 8.5-3.4 16.6-9.4 22.6l-45.4 45.4c62.5 62.5 163.8 62.5 226.3 0c17.5-17.5 30.1-38 37.8-59.8c5.9-16.7 24.2-25.4 40.8-19.5s25.4 24.2 19.5 40.8c-10.8 30.6-28.7 61.7-53.1 86.1c-87.3 87.3-228.7 87.5-315.8 1L70.4 416.4z"/></svg>
            </button>
        </div>
    </div>

    <table id="leasesTable" class="display" style="width:100%">
        <thead>
            <tr>
                <th>IP Address</th>
                <th>MAC Address</th>
                <th>Hostname</th>
                <th>Expires At</th>
                <th>State</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $host = getenv('DB_HOST') ?: '127.0.0.1';
            $db   = getenv('DB_NAME') ?: 'db_kea';
            $user = getenv('DB_USER') ?: 'stork';
            $pass = getenv('DB_PASS');
            $port = getenv('DB_PORT') ?: '5432';
            $dsn = "pgsql:host=$host;port=$port;dbname=$db";

            try {
                $pdo = new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
                $pdo->exec("SET TIME ZONE " . $pdo->quote($tz));

                $sql = "
                    SELECT 
                        ('0.0.0.0'::inet + address)::text as ip_addr,
                        regexp_replace(encode(hwaddr, 'hex'), '(.{2})(?!$)', '\\1:', 'g') as mac_addr,
                        COALESCE(NULLIF(hostname, ''), '-') as hostname,
                        TO_CHAR(expire, 'YYYY-MM-DD HH24:MI:SS') as expires_at,
                        CASE state 
                            WHEN 0 THEN 'Active' 
                            WHEN 1 THEN 'Declined' 
                            WHEN 2 THEN 'Expired'
                            ELSE state::text 
                        END as state_name,
                        state
                    FROM lease4
                    ORDER BY address ASC
                ";
                $stmt = $pdo->query($sql);
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $stateClass = ($row['state'] == 0) ? 'state-active' : 'state-expired';
                    echo "<tr>";
                    echo "<td>" . htmlspecialchars($row['ip_addr']) . "</td>";
                    echo "<td style='font-family: monospace; font-size: 1.05em;'>" . htmlspecialchars($row['mac_addr']) . "</td>";
                    echo "<td>" . htmlspecialchars($row['hostname']) . "</td>";
                    echo "<td>" . htmlspecialchars($row['expires_at']) . "</td>";
                    echo "<td class='$stateClass'>" . htmlspecialchars($row['state_name']) . "</td>";
                    echo "</tr>";
                }
            } catch (PDOException $e) {
                echo "<tr><td colspan='5' style='color: red; text-align: center;'>Помилка: " . $e->getMessage() . "</td></tr>";
            }
            ?>
        </tbody>
    </table>
</div>

<script src="js/jquery.min.js"></script>
<script src="js/jquery.dataTables.min.js"></script>
<script src="js/ip-address.js"></script>

<script>
    $(document).ready(function() {
        var table = $('#leasesTable').DataTable({
            "paging": true,
            "pageLength": 25,
            "lengthMenu": [[10, 25, 50, 100, -1], [10, 25, 50, 100, "Всі"]],
            "columnDefs": [ { "type": "ip-address", "targets": 0 } ],
            "order": [[ 0, "asc" ]],
            "dom": 'lrtip', 
            "language": {
                "lengthMenu": "Показати _MENU_ записів",
                "info": "Записи з _START_ по _END_ із _TOTAL_",
                "zeroRecords": "Нічого не знайдено",
                "paginate": { "first": "Перша", "last": "Остання", "next": "Наступна", "previous": "Попередня" }
            },
            initComplete: function () {
                // 1. Фільтр
                var column = this.api().column(0);
                var select = $('<select><option value="">Всі підмережі</option></select>')
                    .appendTo( $('#subnetFilterContainer') )
                    .on( 'change', function () {
                        var val = $.fn.dataTable.util.escapeRegex($(this).val());
                        var searchVal = val ? '^' + val + '\\.' : '';
                        column.search( searchVal, true, false ).draw();
                    } );
                var subnets = [];
                column.data().unique().each( function ( d, j ) {
                    var ip = d.split('/')[0];
                    var parts = ip.split('.');
                    if (parts.length >= 3) {
                        var subnet = parts[0] + '.' + parts[1] + '.' + parts[2];
                        if (!subnets.includes(subnet)) subnets.push(subnet);
                    }
                } );
                subnets.sort(function(a, b) {
                    var numA = a.split('.').map(Number);
                    var numB = b.split('.').map(Number);
                    for (var i = 0; i < 3; i++) {
                        if (numA[i] !== numB[i]) return numA[i] - numB[i];
                    }
                    return 0;
                });
                subnets.forEach(function(subnet) {
                    select.append( '<option value="'+subnet+'">' + subnet + '.*</option>' );
                });

                // 2. Вставляємо випадайку кількості записів у наш Toolbar
                $('.dataTables_length').appendTo('#lengthContainer');
            }
        });

        $('#globalSearch').on( 'keyup change clear', function () {
            table.search( this.value ).draw();
        } );
    });
</script>

</body>
</html>