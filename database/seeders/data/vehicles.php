<?php

/*
|--------------------------------------------------------------------------
| Vehicle dictionaries seed data
|--------------------------------------------------------------------------
|
| Vehicle types, body types, brands, models and specifications. Edit this file
| to change the initial lists; re-running the seeder is safe: existing rows
| (matched by slug) are kept as is, missing ones are added in list order.
|
*/

return [

    'vehicle_types' => [
        'car' => 'Car',
        'truck' => 'Truck',
        'motorcycle' => 'Motorcycle',
    ],

    // vehicle type slug => body type names
    'body_types' => [
        'car' => [
            'Sedan', 'Hatchback', 'Station Wagon', 'Liftback', 'SUV', 'Crossover',
            'Coupe', 'Convertible', 'Minivan', 'Pickup', 'Van',
        ],
        'truck' => [
            'Box Truck', 'Flatbed Truck', 'Tractor Unit', 'Dump Truck', 'Refrigerated Truck',
            'Tanker', 'Cargo Van', 'Chassis Cab', 'Tow Truck',
        ],
        'motorcycle' => [
            'Sport', 'Naked', 'Touring', 'Cruiser', 'Adventure', 'Enduro',
            'Motocross', 'Scooter', 'Chopper', 'Quad',
        ],
    ],

    'transmissions' => ['Manual', 'Automatic', 'Robotized', 'CVT'],

    'fuel_types' => ['Petrol', 'Diesel', 'Petrol/LPG', 'Hybrid', 'Plug-in Hybrid', 'Electric'],

    'conditions' => ['Undamaged', 'Repaired', 'Damaged', 'Not Running', 'For Parts'],

    // vehicle type slug => [brand name => [model names]]
    'models' => [
        'car' => [
            'Acura' => ['ILX', 'MDX', 'RDX', 'TLX'],
            'Alfa Romeo' => ['Giulia', 'Giulietta', 'Stelvio', 'Tonale'],
            'Audi' => ['A3', 'A4', 'A5', 'A6', 'A7', 'A8', 'Q3', 'Q5', 'Q7', 'Q8', 'e-tron', 'TT'],
            'BMW' => ['1 Series', '2 Series', '3 Series', '4 Series', '5 Series', '7 Series', 'X1', 'X3', 'X5', 'X6', 'X7', 'i3', 'i4', 'iX'],
            'Buick' => ['Encore', 'Enclave', 'Envision'],
            'Cadillac' => ['CT5', 'Escalade', 'XT4', 'XT5', 'XT6'],
            'Chevrolet' => ['Bolt', 'Camaro', 'Corvette', 'Equinox', 'Malibu', 'Silverado', 'Spark', 'Tahoe', 'Trax', 'Volt'],
            'Chrysler' => ['200', '300', 'Pacifica'],
            'Citroen' => ['Berlingo', 'C3', 'C4', 'C5 Aircross', 'C-Elysee'],
            'Dacia' => ['Duster', 'Logan', 'Sandero', 'Spring'],
            'Dodge' => ['Challenger', 'Charger', 'Durango', 'Grand Caravan', 'Journey'],
            'Fiat' => ['500', '500X', 'Doblo', 'Panda', 'Tipo'],
            'Ford' => ['Edge', 'Escape', 'Explorer', 'F-150', 'Fiesta', 'Focus', 'Fusion', 'Kuga', 'Mondeo', 'Mustang', 'Mustang Mach-E', 'Ranger'],
            'Genesis' => ['G70', 'G80', 'GV70', 'GV80'],
            'GMC' => ['Acadia', 'Sierra', 'Terrain', 'Yukon'],
            'Honda' => ['Accord', 'Civic', 'CR-V', 'HR-V', 'Jazz', 'Odyssey', 'Pilot'],
            'Hyundai' => ['Accent', 'Elantra', 'i10', 'i20', 'i30', 'Ioniq 5', 'Kona', 'Palisade', 'Santa Fe', 'Sonata', 'Tucson'],
            'Infiniti' => ['Q50', 'Q60', 'QX50', 'QX60', 'QX80'],
            'Jaguar' => ['E-Pace', 'F-Pace', 'F-Type', 'I-Pace', 'XE', 'XF'],
            'Jeep' => ['Cherokee', 'Compass', 'Grand Cherokee', 'Renegade', 'Wrangler'],
            'Kia' => ['Ceed', 'EV6', 'K5', 'Niro', 'Picanto', 'Rio', 'Sorento', 'Soul', 'Sportage', 'Stinger'],
            'Land Rover' => ['Defender', 'Discovery', 'Discovery Sport', 'Range Rover', 'Range Rover Evoque', 'Range Rover Sport', 'Range Rover Velar'],
            'Lexus' => ['ES', 'GS', 'GX', 'IS', 'LX', 'NX', 'RX', 'UX'],
            'Lincoln' => ['Aviator', 'Corsair', 'Navigator', 'Nautilus'],
            'Mazda' => ['2', '3', '6', 'CX-3', 'CX-30', 'CX-5', 'CX-60', 'CX-9', 'MX-5'],
            'Mercedes-Benz' => ['A-Class', 'C-Class', 'CLA', 'CLS', 'E-Class', 'EQE', 'EQS', 'G-Class', 'GLA', 'GLC', 'GLE', 'GLS', 'S-Class', 'V-Class'],
            'Mini' => ['Clubman', 'Cooper', 'Countryman'],
            'Mitsubishi' => ['ASX', 'Eclipse Cross', 'L200', 'Lancer', 'Outlander', 'Pajero'],
            'Nissan' => ['Altima', 'Juke', 'Leaf', 'Micra', 'Murano', 'Navara', 'Pathfinder', 'Qashqai', 'Rogue', 'Sentra', 'X-Trail'],
            'Opel' => ['Astra', 'Corsa', 'Grandland', 'Insignia', 'Mokka', 'Zafira'],
            'Peugeot' => ['208', '308', '408', '508', '2008', '3008', '5008', 'Partner'],
            'Porsche' => ['911', 'Cayenne', 'Macan', 'Panamera', 'Taycan'],
            'Renault' => ['Arkana', 'Captur', 'Clio', 'Kadjar', 'Koleos', 'Megane', 'Scenic', 'Zoe'],
            'Seat' => ['Arona', 'Ateca', 'Ibiza', 'Leon', 'Tarraco'],
            'Skoda' => ['Enyaq', 'Fabia', 'Kamiq', 'Karoq', 'Kodiaq', 'Octavia', 'Rapid', 'Scala', 'Superb'],
            'Subaru' => ['Ascent', 'Crosstrek', 'Forester', 'Impreza', 'Legacy', 'Outback', 'WRX'],
            'Suzuki' => ['Ignis', 'Jimny', 'SX4', 'Swift', 'Vitara'],
            'Tesla' => ['Model 3', 'Model S', 'Model X', 'Model Y', 'Cybertruck'],
            'Toyota' => ['4Runner', 'Auris', 'Avalon', 'C-HR', 'Camry', 'Corolla', 'Highlander', 'Land Cruiser', 'Land Cruiser Prado', 'Prius', 'RAV4', 'Sequoia', 'Tacoma', 'Tundra', 'Yaris'],
            'Volkswagen' => ['Arteon', 'Atlas', 'Golf', 'ID.3', 'ID.4', 'Jetta', 'Passat', 'Polo', 'T-Roc', 'Tiguan', 'Touareg', 'Touran'],
            'Volvo' => ['S60', 'S90', 'V60', 'V90', 'XC40', 'XC60', 'XC90'],
        ],
        'truck' => [
            'DAF' => ['CF', 'LF', 'XF', 'XG'],
            'Ford' => ['Transit', 'Transit Custom', 'F-MAX'],
            'Isuzu' => ['N-Series', 'F-Series'],
            'Iveco' => ['Daily', 'Eurocargo', 'S-Way', 'Stralis'],
            'MAN' => ['TGE', 'TGL', 'TGM', 'TGS', 'TGX'],
            'Mercedes-Benz' => ['Actros', 'Arocs', 'Atego', 'Sprinter', 'Vito'],
            'Renault' => ['Master', 'Trafic', 'Renault Trucks T', 'Renault Trucks D'],
            'Scania' => ['G-Series', 'P-Series', 'R-Series', 'S-Series'],
            'Volkswagen' => ['Crafter', 'Transporter', 'Amarok'],
            'Volvo' => ['FE', 'FH', 'FL', 'FM', 'FMX'],
        ],
        'motorcycle' => [
            'BMW' => ['F 900 R', 'G 310 R', 'R 1250 GS', 'R 1250 RT', 'S 1000 RR'],
            'Ducati' => ['Monster', 'Multistrada', 'Panigale V4', 'Scrambler', 'Diavel'],
            'Harley-Davidson' => ['Fat Boy', 'Iron 883', 'Road Glide', 'Sportster S', 'Street Glide'],
            'Honda' => ['Africa Twin', 'CB500F', 'CB650R', 'CBR600RR', 'CBR1000RR', 'Gold Wing', 'PCX', 'Rebel 500'],
            'Kawasaki' => ['Ninja 400', 'Ninja ZX-10R', 'Versys 650', 'Vulcan S', 'Z650', 'Z900'],
            'KTM' => ['390 Duke', '790 Duke', '890 Adventure', '1290 Super Duke R', 'EXC 300'],
            'Suzuki' => ['GSX-R750', 'GSX-S1000', 'Hayabusa', 'SV650', 'V-Strom 650'],
            'Triumph' => ['Bonneville', 'Speed Triple', 'Street Triple', 'Tiger 900', 'Trident 660'],
            'Yamaha' => ['MT-07', 'MT-09', 'NMAX', 'Tenere 700', 'TMAX', 'Tracer 9', 'YZF-R1', 'YZF-R6'],
        ],
    ],

];
