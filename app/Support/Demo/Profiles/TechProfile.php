<?php

namespace App\Support\Demo\Profiles;

/**
 * VOLTA TECH HUB LTD (plan 06 D1, owner 2026-12-29): a phone, laptop and
 * accessories shop in Accra, GHS, with one warehouse and one shop. Shows
 * serial numbers, barcodes, retail and wholesale price lists, USD imports
 * with landed costs, walk-in sales, repairs and stock work.
 *
 * Product order matters: sections pick products by position. The first
 * sixteen are quantity-tracked accessories and networking (the general
 * sales history and local restocking use them); phones and laptops, tracked
 * by serial number, come after. Append new rows, never insert.
 */
class TechProfile extends AbstractDemoProfile
{
    public function key(): string
    {
        return 'tech';
    }

    public function loginName(): string
    {
        return 'demo.volta';
    }

    public function emailDomain(): string
    {
        return 'voltatech.example.com';
    }

    public function sections(): array
    {
        return [
            'grants', 'user', 'accounting', 'contacts', 'products', 'pricelists',
            'sales', 'purchases', 'imports', 'retail', 'stock', 'hr', 'procedures',
            'timeoff', 'messages',
        ];
    }

    public function customers(): array
    {
        return [
            ['Osu Gadget Resellers', 'Accra', '+233 24 700 1101'],
            ['Kumasi Phone World', 'Kumasi', '+233 32 204 1102'],
            ['Airport City Consulting Ltd', 'Accra', '+233 30 278 1103'],
            ['Tema Port Clearing Agency', 'Tema', '+233 30 321 1104'],
            ['Legon Student Union Shop', 'Accra', '+233 20 561 1105'],
            ['Takoradi Mobile Hub', 'Takoradi', '+233 31 204 1106'],
            ['Ridge Medical Centre', 'Accra', '+233 30 266 1107'],
            ['Cantonments Law Chambers', 'Accra', '+233 30 277 1108'],
            ['Adenta Cyber Cafe', 'Accra', '+233 27 331 1109'],
            ['Cape Coast Teachers Co-op', 'Cape Coast', '+233 33 214 1110'],
            ['Spintex Logistics Ltd', 'Accra', '+233 30 282 1111'],
            ['East Legon International School', 'Accra', '+233 55 121 1112'],
            ['Achimota Mall Kiosk', 'Accra', '+233 24 701 1113'],
            ['Ho Tech Traders', 'Ho', '+233 36 203 1114'],
            ['Kasoa Smart Accessories', 'Kasoa', '+233 27 332 1115'],
            // Last: walk-in buyers at the shop counter.
            ['Walk-in Customer', 'Accra', '+233 30 000 1199'],
        ];
    }

    public function suppliers(): array
    {
        return [
            // Foreign: paid in USD, goods arrive by sea (imports section).
            ['Shenzhen Brightway Electronics Co', 'Shenzhen', '+86 755 0000 2101'],
            ['Dubai Gulf Devices Trading LLC', 'Dubai', '+971 4 000 2102'],
            // Local: restocking in GHS.
            ['Accra Accessories Wholesale', 'Accra', '+233 30 251 2103'],
            ['Kumasi Cables and Chargers', 'Kumasi', '+233 32 205 2104'],
            ['Tema Freight and Clearing', 'Tema', '+233 30 322 2105'],
            ['Ghana Revenue Authority (Customs)', 'Tema', '+233 30 323 2106'],
        ];
    }

    public function products(): array
    {
        return [
            // 0-15: accessories and networking, by quantity.
            ['USB-C Fast Charger 25W', 'Accessories / Chargers', 120.0, 55.0, 150, false, '6034000100017'],
            ['Lightning Charger 20W', 'Accessories / Chargers', 150.0, 70.0, 100, false, '6034000100024'],
            ['Power Bank 20000mAh', 'Accessories / Chargers', 280.0, 150.0, 80, false, '6034000100031'],
            ['USB-C Cable 1m', 'Accessories / Cables', 40.0, 15.0, 300, false, '6034000100048'],
            ['HDMI Cable 2m', 'Accessories / Cables', 60.0, 25.0, 120, false, '6034000100055'],
            ['Wireless Earbuds', 'Accessories / Audio', 350.0, 180.0, 70, false, '6034000100062'],
            ['Bluetooth Speaker Mini', 'Accessories / Audio', 420.0, 230.0, 40, false, '6034000100079'],
            ['Phone Case (assorted)', 'Accessories / Cases and screen guards', 60.0, 18.0, 250, false, '6034000100086'],
            ['Tempered Glass Screen Guard', 'Accessories / Cases and screen guards', 35.0, 8.0, 400, false, '6034000100093'],
            ['Laptop Bag 15.6"', 'Accessories / Bags', 220.0, 110.0, 60, false, '6034000100109'],
            ['Wireless Mouse', 'Accessories / Computer', 95.0, 40.0, 120, false, '6034000100116'],
            ['USB Keyboard', 'Accessories / Computer', 110.0, 50.0, 80, false, '6034000100123'],
            ['Flash Drive 64 GB', 'Accessories / Storage', 75.0, 32.0, 150, false, '6034000100130'],
            ['Wi-Fi Router Dual Band', 'Networking / Routers', 650.0, 400.0, 30, false, '6034000100147'],
            ['4G MiFi Pocket Router', 'Networking / Routers', 480.0, 290.0, 35, false, '6034000100154'],
            ['Network Switch 8-port', 'Networking / Switches', 320.0, 190.0, 25, false, '6034000100161'],
            // 16-25: phones and laptops, by serial number.
            ['Smartphone A15 128 GB', 'Phones / Smartphones', 2400.0, 1750.0, 12, false, '6034000200014', 'serial'],
            ['Smartphone S24 256 GB', 'Phones / Smartphones', 9800.0, 7600.0, 6, false, '6034000200021', 'serial'],
            ['Smartphone Note 13 128 GB', 'Phones / Smartphones', 3300.0, 2450.0, 10, false, '6034000200038', 'serial'],
            ['Feature Phone Dual SIM', 'Phones / Basic phones', 280.0, 160.0, 20, false, '6034000200045', 'serial'],
            ['Tablet 10" 64 GB', 'Phones / Tablets', 2900.0, 2100.0, 8, false, '6034000200052', 'serial'],
            ['Laptop 14" Core i5 16 GB', 'Laptops / Business', 9500.0, 7200.0, 8, false, '6034000300013', 'serial'],
            ['Laptop 15.6" Core i7 16 GB', 'Laptops / Business', 13500.0, 10400.0, 5, false, '6034000300020', 'serial'],
            ['Laptop 14" Celeron 8 GB', 'Laptops / Student', 4200.0, 3100.0, 10, false, '6034000300037', 'serial'],
            ['Chromebook 11.6"', 'Laptops / Student', 3600.0, 2600.0, 8, false, '6034000300044', 'serial'],
            ['Gaming Laptop RTX 4060', 'Laptops / Gaming', 21000.0, 16500.0, 3, false, '6034000300051', 'serial'],
            // 26-32: repair parts, by quantity.
            ['Screen Replacement A15', 'Repairs / Parts', 650.0, 380.0, 15, false, '6034000400012'],
            ['Screen Replacement Note 13', 'Repairs / Parts', 850.0, 520.0, 10, false, '6034000400029'],
            ['Battery Replacement (phone)', 'Repairs / Parts', 300.0, 140.0, 25, false, '6034000400036'],
            ['Charging Port Module', 'Repairs / Parts', 150.0, 60.0, 30, false, '6034000400043'],
            ['Laptop Battery 4-cell', 'Repairs / Parts', 750.0, 450.0, 8, false, '6034000400050'],
            ['SSD 512 GB (upgrade)', 'Repairs / Parts', 700.0, 430.0, 20, false, '6034000400067'],
            ['RAM 8 GB DDR4 (upgrade)', 'Repairs / Parts', 420.0, 250.0, 20, false, '6034000400074'],
            // 33-37: services.
            ['Phone Repair (labour)', 'Repairs / Labour', 150.0, 0.0, 0, true],
            ['Laptop Repair (labour)', 'Repairs / Labour', 250.0, 0.0, 0, true],
            ['Data Transfer and Setup', 'Repairs / Labour', 100.0, 0.0, 0, true],
            ['Extended Warranty 12 months', 'Services', 450.0, 0.0, 0, true],
            ['Office Network Installation', 'Services', 1500.0, 0.0, 0, true],
            // 38-39: more accessories.
            ['Smart Watch Fitness', 'Accessories / Audio', 550.0, 310.0, 30, false, '6034000100178'],
            ['Car Phone Holder', 'Accessories / Cases and screen guards', 70.0, 25.0, 90, false, '6034000100185'],
        ];
    }

    public function employees(): array
    {
        return [
            ['Kwesi Appiah', 'Managing Director', 'Management'],
            ['Akua Nyarko', 'Accountant', 'Finance'],
            ['Selorm Agbeko', 'Shop Manager', 'Sales'],
            ['Dzifa Kpodo', 'Sales Assistant', 'Sales'],
            ['Kobby Arthur', 'Corporate Sales Executive', 'Sales'],
            ['Elikem Dogbe', 'Repair Technician', 'Repairs'],
            ['Naa Lamley Tetteh', 'Repair Technician', 'Repairs'],
            ['Yaw Ofori', 'Storekeeper', 'Warehouse'],
        ];
    }

    public function purchasePlan(): array
    {
        // Local restocking in GHS (suppliers 2 and 3); the newest two stay
        // requests for quotation.
        return [[2, 7, 150], [3, 3, 200], [2, 8, 200], [3, 0, 80], [2, 10, 60], [3, 4, 60], [2, 12, 100], [3, 1, 50]];
    }

    public function quotations(): array
    {
        // Corporate buyers: laptops for an office, phones for staff, a network.
        return [[21, 6], [16, 20], [37, 1]];
    }

    public function expenses(): array
    {
        return [
            ['Shop rent (Oxford Street)', 6500], ['Warehouse rent (Kaneshie)', 3200], ['Electricity (ECG)', 1400],
            ['Internet (fibre)', 550], ['Security services', 900], ['Shop rent (Oxford Street)', 6500],
            ['Electricity (ECG)', 1650], ['Radio advert (promotion)', 2500],
        ];
    }

    public function procedures(): array
    {
        return [
            ['title' => 'How to book a phone repair', 'summary' => 'Take in a customer\'s phone for repair at the counter.', 'folder' => 'Repairs', 'steps' => [
                ['Check the phone with the customer', 'Note the model, the serial number (IMEI) and every visible crack or dent on the job card.'],
                ['Back up and remove the SIM', 'Offer a data backup. Hand the SIM and memory card back to the customer.'],
                ['Quote and take a deposit', 'Quote labour plus parts from the price list and take half as a deposit. Give the customer the job card number.'],
                ['Tag and store the phone', 'Put the job card number on the phone and place it on the repairs shelf.'],
            ]],
            ['title' => 'Checking serial numbers on delivery', 'summary' => 'Receive phones and laptops so each unit can be traced.', 'folder' => 'Warehouse', 'steps' => [
                ['Count the boxes', 'Compare the boxes with the purchase order before signing the waybill.'],
                ['Scan each serial number', 'Scan the serial number or IMEI on every box into the receipt.'],
                ['Report differences', 'A missing or damaged unit is reported to the shop manager the same day.'],
            ]],
        ];
    }

    public function extras(): array
    {
        return [
            // pricelists: resellers buy on the wholesale list.
            'price_lists' => [
                ['name' => 'Retail', 'percentage' => null, 'items' => [[0, 3, 110.0], [3, 5, 35.0], [8, 3, 30.0], [5, 2, 330.0]], 'customers' => [15]],
                ['name' => 'Wholesale (resellers)', 'percentage' => -12.0, 'items' => [], 'customers' => [0, 1, 5, 13, 14]],
            ],
            // imports: USD orders from the foreign suppliers; duty and
            // freight added to the stock cost (landed costs).
            'imports' => [
                'currency' => 'USD',
                // US dollars per cedi (the company currency is 1).
                'rate'     => 0.065,
                'orders'   => [
                    [0, [[0, 200, 3.2], [3, 400, 0.8], [5, 100, 10.5], [13, 30, 24.0]]],
                    [1, [[2, 80, 8.5], [14, 40, 17.0], [38, 40, 18.0]]],
                ],
                'charges'  => [['Import duty and VAT (customs)', 9800.0], ['Sea freight and clearing', 6200.0]],
            ],
            // retail: walk-in counter sales and repairs.
            'walk_in' => [
                'customer' => 15,
                // product, quantity, paid by cash or momo
                'sales'    => [[0, 2, 'cash'], [8, 3, 'momo'], [5, 1, 'cash'], [3, 4, 'momo'], [16, 1, 'momo'], [10, 1, 'cash'], [7, 2, 'momo'], [39, 1, 'cash']],
            ],
            // customer, labour, part
            'repairs' => [[15, 33, 26], [8, 33, 28], [6, 34, 31]],
            // stock: reorder minimums above what is on hand, one count with a
            // difference, and goods moved from the warehouse to the shop.
            'reorder'  => [[17, 10.0], [25, 5.0], [27, 15.0], [30, 12.0]],
            'count'    => [7, -6.0],
            'shop'     => ['name' => 'Oxford Street Shop', 'code' => 'SHOP', 'transfer' => [[0, 20], [8, 50], [3, 40]]],
            // messages: a promotion to every customer (left a draft; see DemoMessages).
            'promotion' => ['title' => 'Back to school laptop deals', 'body' => 'Hello {name}, student laptops from GHS 3,600 at {company} this month. Visit our Oxford Street shop.'],
        ];
    }
}
