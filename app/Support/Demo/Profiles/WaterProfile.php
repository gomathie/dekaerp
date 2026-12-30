<?php

namespace App\Support\Demo\Profiles;

/**
 * NORTHSTAR GROUP LTD (company #10, owner decision 2026-12-26): a water and
 * distribution business in Ghana. Moved unchanged from DemoData (plan 06
 * P1), so #10's output stays the same.
 */
class WaterProfile extends AbstractDemoProfile
{
    /** @var list<array{0: string, 1: string, 2: string}> name, city, phone */
    public const CUSTOMERS = [
        ['Accra Fresh Mart', 'Accra', '+233 30 255 0101'],
        ['Kumasi Central Stores', 'Kumasi', '+233 32 202 0102'],
        ['Tema Harbour Supplies', 'Tema', '+233 30 320 0103'],
        ['Osu Corner Shop', 'Accra', '+233 24 410 0104'],
        ['Takoradi Wholesale Ltd', 'Takoradi', '+233 31 202 0105'],
        ['Cape Coast Traders', 'Cape Coast', '+233 33 213 0106'],
        ['Madina Market Ventures', 'Accra', '+233 20 560 0107'],
        ['Tamale Northern Distributors', 'Tamale', '+233 37 202 0108'],
        ['Ho Valley Provisions', 'Ho', '+233 36 202 0109'],
        ['Kasoa Mini Mart', 'Kasoa', '+233 27 330 0110'],
        ['Spintex Office Solutions', 'Accra', '+233 30 281 0111'],
        ['East Legon Events Co', 'Accra', '+233 55 120 0112'],
        ['Sunyani Agro Traders', 'Sunyani', '+233 35 202 0113'],
        ['Koforidua Family Stores', 'Koforidua', '+233 34 202 0114'],
        ['Labadi Beach Hotel Supplies', 'Accra', '+233 30 277 0115'],
    ];

    /** @var list<array{0: string, 1: string, 2: string}> */
    public const SUPPLIERS = [
        ['Volta Packaging Ltd', 'Tema', '+233 30 330 0201'],
        ['Golden Film Plastics', 'Accra', '+233 30 290 0202'],
        ['Ashanti Print Labels', 'Kumasi', '+233 32 203 0203'],
        ['Tema Fuel Station', 'Tema', '+233 30 331 0204'],
        ['Accra Office Depot', 'Accra', '+233 30 250 0205'],
        ['Kwame Auto Parts', 'Kumasi', '+233 24 880 0206'],
        ['Ghana Water Equipment Co', 'Accra', '+233 30 299 0207'],
        ['Coastal Logistics Partners', 'Takoradi', '+233 31 203 0208'],
    ];

    /** @var list<array{0: string, 1: string, 2: float, 3: float, 4: float, 5: bool}> name, category, price, cost, opening stock, service */
    public const PRODUCTS = [
        ['Northstar Bottled Water 500ml (pack of 12)', 'Beverages', 18.0, 9.5, 900, false],
        ['Northstar Bottled Water 1.5L (pack of 6)', 'Beverages', 22.0, 11.0, 600, false],
        ['Dispenser Water 18.9L', 'Beverages', 25.0, 12.0, 300, false],
        ['Fruit Juice 1L', 'Beverages', 15.0, 8.0, 400, false],
        ['Office Paper A4 (ream)', 'Office supplies', 45.0, 30.0, 200, false],
        ['Printer Toner Black', 'Office supplies', 380.0, 250.0, 40, false],
        ['Plastic Chairs', 'Furniture', 120.0, 70.0, 150, false],
        ['Water Dispenser Unit', 'Equipment', 950.0, 600.0, 80, false],
        ['Delivery Service (Accra)', 'Services', 150.0, 0.0, 0, true],
        ['Dispenser Installation', 'Services', 200.0, 0.0, 0, true],
        ['Monthly Maintenance Contract', 'Services', 500.0, 0.0, 0, true],
        // Appended, never inserted: sales and purchases pick products by position.
        ['Laptop 14" Core i5, 16 GB', 'Technology', 9500.0, 7200.0, 60, false],
        ['Monitor 24" Full HD', 'Technology', 1800.0, 1250.0, 80, false],
        ['Smartphone 128 GB', 'Technology', 3200.0, 2400.0, 90, false],
        ['Wireless Router Dual Band', 'Technology', 650.0, 420.0, 120, false],
        ['POS Terminal with Receipt Printer', 'Technology', 4800.0, 3500.0, 60, false],
        ['Barcode Scanner USB', 'Technology', 450.0, 280.0, 150, false],
        ['UPS 1500VA Backup', 'Technology', 1400.0, 950.0, 70, false],
        ['External SSD 1 TB', 'Technology', 1100.0, 760.0, 100, false],
        ['IT Setup and Support (per hour)', 'Services', 250.0, 0.0, 0, true],
    ];

    /** @var list<array{0: string, 1: string, 2: string}> name, job title, department */
    public const EMPLOYEES = [
        ['Kwame Mensah', 'Managing Director', 'Management'],
        ['Abena Owusu', 'Finance Manager', 'Finance'],
        ['Kofi Boateng', 'Accountant', 'Finance'],
        ['Ama Asante', 'Sales Manager', 'Sales'],
        ['Yaw Darko', 'Sales Representative', 'Sales'],
        ['Efua Addo', 'Sales Representative', 'Sales'],
        ['Kojo Amponsah', 'Production Supervisor', 'Production'],
        ['Akosua Frimpong', 'Machine Operator', 'Production'],
        ['Kwabena Osei', 'Fleet Manager', 'Logistics'],
        ['Esi Quaye', 'Dispatcher', 'Logistics'],
        ['Nana Agyeman', 'Driver', 'Logistics'],
        ['Adwoa Sarpong', 'HR Officer', 'Human Resources'],
    ];

    /** @var list<array{0: string, 1: string, 2: string, 3: int}> registration, name, type, capacity kg */
    public const VEHICLES = [
        ['GR 2451-21', 'Northstar Truck 1 (Isuzu NPR)', 'Box truck', 4000],
        ['GR 3302-22', 'Northstar Truck 2 (Isuzu NPR)', 'Box truck', 4000],
        ['GT 1187-20', 'Northstar Tipper (Tata)', 'Heavy truck', 10000],
        ['GW 7765-23', 'Delivery Van (Toyota Hiace)', 'Van', 1200],
        ['GN 5520-22', 'Delivery Van (Nissan Urvan)', 'Van', 1200],
        ['GE 9014-24', 'Pickup (Toyota Hilux)', 'Pickup', 900],
        ['GR 6638-23', 'Pool Car (Toyota Corolla)', 'Car', 300],
    ];

    public function key(): string
    {
        return 'water';
    }

    public function loginName(): string
    {
        // Kept from before profiles: production's #10 login is demo@<host>.
        return 'demo';
    }

    public function emailDomain(): string
    {
        return 'northstar.example.com';
    }

    public function sections(): array
    {
        return [
            'grants', 'user', 'accounting', 'contacts', 'products', 'sales',
            'purchases', 'factory', 'fleet', 'logistics', 'hr', 'procedures',
            'bank', 'recurring', 'bookings', 'timeoff', 'letters',
        ];
    }

    public function customers(): array
    {
        return self::CUSTOMERS;
    }

    public function suppliers(): array
    {
        return self::SUPPLIERS;
    }

    public function products(): array
    {
        return self::PRODUCTS;
    }

    public function employees(): array
    {
        return self::EMPLOYEES;
    }

    public function vehicles(): array
    {
        return self::VEHICLES;
    }

    public function purchasePlan(): array
    {
        return [[0, 0, 400], [1, 1, 300], [2, 4, 100], [4, 5, 20], [6, 7, 10], [0, 2, 200], [1, 3, 200], [4, 6, 80]];
    }

    public function quotations(): array
    {
        return [[7, 4], [6, 50], [10, 12]];
    }

    public function expenses(): array
    {
        return [
            ['Office rent', 4500], ['Electricity (ECG)', 1850], ['Internet and phone', 650],
            ['Fuel for generator', 900], ['Cleaning services', 400], ['Office rent', 4500],
            ['Electricity (ECG)', 2100], ['Staff lunch', 350], ['Office rent', 4500], ['Water bill (GWCL)', 300],
        ];
    }

    public function procedures(): array
    {
        return [
            ['title' => 'Daily sachet machine start-up', 'summary' => 'Start the filling line at the beginning of a shift.', 'folder' => 'Factory', 'steps' => [
                ['Check the water treatment unit', 'Confirm the RO pressure gauge reads between 8 and 10 bar.'],
                ['Load the film roll', 'Use the roll issued for this shift and write its lot number on the shift sheet.'],
                ['Run ten test sachets', 'Discard them and check the seal and the printed date.'],
            ]],
            ['title' => 'Loading a delivery truck safely', 'summary' => 'Load and secure bags on a Northstar truck.', 'folder' => 'Factory', 'steps' => [
                ['Check the vehicle papers', 'Insurance and roadworthiness must be valid.'],
                ['Load heaviest first', 'Stack bags no higher than the side rails.'],
                ['Strap and sign', 'Strap the load and sign the loading sheet with the driver.'],
            ]],
        ];
    }
}
