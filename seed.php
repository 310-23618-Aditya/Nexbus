<?php
require_once __DIR__ . '/includes/db.php';

echo "Starting Database Seeding...\n";

// 50 Major Indian Cities
$cities = [
    'Mumbai', 'Delhi', 'Bangalore', 'Hyderabad', 'Ahmedabad', 'Chennai', 'Kolkata', 'Surat', 'Pune', 'Jaipur',
    'Lucknow', 'Kanpur', 'Nagpur', 'Indore', 'Thane', 'Bhopal', 'Visakhapatnam', 'Pimpri-Chinchwad', 'Patna', 'Vadodara',
    'Ghaziabad', 'Ludhiana', 'Agra', 'Nashik', 'Faridabad', 'Meerut', 'Rajkot', 'Kalyan-Dombivli', 'Vasai-Virar', 'Varanasi',
    'Srinagar', 'Aurangabad', 'Dhanbad', 'Amritsar', 'Navi Mumbai', 'Allahabad', 'Howrah', 'Ranchi', 'Gwalior', 'Jabalpur',
    'Coimbatore', 'Vijayawada', 'Jodhpur', 'Madurai', 'Raipur', 'Kota', 'Guwahati', 'Chandigarh', 'Solapur', 'Hubli-Dharwad'
];

// 5 Distinct Bus Types
$bus_types_data = [
    ['name' => 'Volvo B11R AC Seater', 'type' => 'AC', 'layout' => 'Seater', 'seats' => 40],
    ['name' => 'Ashok Leyland Non-AC Seater', 'type' => 'Non-AC', 'layout' => 'Seater', 'seats' => 48],
    ['name' => 'Scania Multi-Axle AC Sleeper', 'type' => 'AC', 'layout' => 'Sleeper', 'seats' => 30],
    ['name' => 'Tata Marcopolo Non-AC Sleeper', 'type' => 'Non-AC', 'layout' => 'Sleeper', 'seats' => 30],
    ['name' => 'BharatBenz AC Semi-Sleeper', 'type' => 'AC', 'layout' => 'Semi-Sleeper', 'seats' => 36]
];

try {
    // 1. Clear existing schedules, routes, buses
    echo "Clearing old data...\n";
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0;");
    $pdo->exec("TRUNCATE TABLE schedules;");
    $pdo->exec("TRUNCATE TABLE routes;");
    $pdo->exec("TRUNCATE TABLE buses;");
    $pdo->exec("TRUNCATE TABLE bookings;");
    $pdo->exec("TRUNCATE TABLE payments;");
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1;");

    // 2. Insert Buses
    echo "Inserting 5 distinct bus types (20 buses total)...\n";
    $bus_ids = [];
    for ($i = 1; $i <= 20; $i++) {
        $type_data = $bus_types_data[array_rand($bus_types_data)];
        $bus_number = 'MH-' . str_pad(rand(1, 40), 2, '0', STR_PAD_LEFT) . '-' . chr(rand(65, 90)) . chr(rand(65, 90)) . '-' . rand(1000, 9999);
        
        $stmt = $pdo->prepare("INSERT INTO buses (bus_name, bus_number, bus_type, seat_layout, total_seats) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([
            $type_data['name'], 
            $bus_number, 
            $type_data['type'], 
            $type_data['layout'], 
            $type_data['seats']
        ]);
        $bus_ids[] = $pdo->lastInsertId();
    }

    // 3. Insert Routes
    echo "Inserting routes between 50 cities...\n";
    $route_ids = [];
    
    // Guaranteed Popular Routes
    $guaranteed_routes = [
        ['src' => 'Mumbai', 'dest' => 'Pune', 'dist' => 150, 'dur' => 3],
        ['src' => 'Pune', 'dest' => 'Mumbai', 'dist' => 150, 'dur' => 3],
        ['src' => 'Bangalore', 'dest' => 'Hyderabad', 'dist' => 570, 'dur' => 9],
        ['src' => 'Delhi', 'dest' => 'Jaipur', 'dist' => 280, 'dur' => 5],
        ['src' => 'Chennai', 'dest' => 'Bangalore', 'dist' => 350, 'dur' => 6],
    ];
    
    foreach ($guaranteed_routes as $gr) {
        $stmt = $pdo->prepare("INSERT INTO routes (source_city, destination_city, distance_km, estimated_duration) VALUES (?, ?, ?, ?)");
        $stmt->execute([$gr['src'], $gr['dest'], $gr['dist'], $gr['dur'] . ' Hours']);
        $route_ids[] = $pdo->lastInsertId();
    }

    // Create random routes
    for ($i = 0; $i < 195; $i++) {
        $src = $cities[array_rand($cities)];
        $dest = $cities[array_rand($cities)];
        
        while ($src === $dest) {
            $dest = $cities[array_rand($cities)];
        }
        
        $distance = rand(100, 1500);
        $duration_hours = ceil($distance / 60); // approx 60km/h
        
        $stmt = $pdo->prepare("INSERT INTO routes (source_city, destination_city, distance_km, estimated_duration) VALUES (?, ?, ?, ?)");
        $stmt->execute([$src, $dest, $distance, $duration_hours . ' Hours']);
        $route_ids[] = $pdo->lastInsertId();
    }

    // 4. Insert Schedules
    echo "Inserting 500 schedules for today, tomorrow, and next week...\n";
    $dates = [
        date('Y-m-d'), // Today
        date('Y-m-d', strtotime('+1 day')), // Tomorrow
        date('Y-m-d', strtotime('+2 days')),
        date('Y-m-d', strtotime('+3 days'))
    ];

    // Guaranteed schedules for the guaranteed routes
    for ($i = 0; $i < 5; $i++) {
        $route_id = $route_ids[$i]; // The first 5 are the guaranteed routes
        foreach ([$dates[0], $dates[1]] as $date) { // Today and Tomorrow
            // Add 3 buses for each of these guaranteed routes
            for ($j = 0; $j < 3; $j++) {
                $bus_id = $bus_ids[array_rand($bus_ids)];
                $hour = str_pad(rand(6, 22), 2, '0', STR_PAD_LEFT);
                $minute = ['00', '15', '30', '45'][array_rand(['00', '15', '30', '45'])];
                $departure = "$date $hour:$minute:00";
                
                $stmt = $pdo->prepare("SELECT estimated_duration FROM routes WHERE id = ?");
                $stmt->execute([$route_id]);
                $route = $stmt->fetch();
                $duration_val = (int)str_replace(' Hours', '', $route['estimated_duration']);
                $arrival = date('Y-m-d H:i:s', strtotime($departure . " + $duration_val hours"));
                
                $base_fare = rand(500, 2000);
                
                $stmt = $pdo->prepare("INSERT INTO schedules (bus_id, route_id, departure_time, arrival_time, base_fare) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$bus_id, $route_id, $departure, $arrival, $base_fare]);
            }
        }
    }

    for ($i = 0; $i < 470; $i++) {
        $bus_id = $bus_ids[array_rand($bus_ids)];
        $route_id = $route_ids[array_rand($route_ids)];
        
        $date = $dates[array_rand($dates)];
        $hour = str_pad(rand(5, 23), 2, '0', STR_PAD_LEFT);
        $minute = ['00', '15', '30', '45'][array_rand(['00', '15', '30', '45'])];
        
        $departure = "$date $hour:$minute:00";
        
        // Calculate arrival time based on duration
        $stmt = $pdo->prepare("SELECT estimated_duration FROM routes WHERE id = ?");
        $stmt->execute([$route_id]);
        $route = $stmt->fetch();
        $duration_val = (int)str_replace(' Hours', '', $route['estimated_duration']);
        
        $arrival = date('Y-m-d H:i:s', strtotime($departure . " + $duration_val hours"));
        
        $base_fare = rand(400, 2500);
        
        $stmt = $pdo->prepare("INSERT INTO schedules (bus_id, route_id, departure_time, arrival_time, base_fare) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$bus_id, $route_id, $departure, $arrival, $base_fare]);
    }

    echo "Seeding completed successfully!\n";

} catch (Exception $e) {
    echo "Seeding failed: " . $e->getMessage() . "\n";
}
