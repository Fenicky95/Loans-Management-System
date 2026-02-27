<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Client;

class ClientSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $clients = [
            [
                'client_id' => 'RM1029',
                'title' => 'MR',
                'first_name' => 'NICHOY',
                'last_name' => 'ADAMS',
                'phone_1' => '3278758',
                'address_1' => '40 SEYMOUR DRIVE',
                'address_2' => 'GEORGE TOWN',
                'place_of_employment' => 'PEPPERS',
                'work_permit_exp_date' => '2023-05-17',
                'ref_title' => 'MR',
                'ref_first_name' => 'ANDREW',
                'ref_last_name' => 'DALE',
                'ref_phone' => '9236182',
            ],
            [
                'client_id' => 'RM1056',
                'title' => 'MR',
                'first_name' => 'JOHN',
                'last_name' => 'ALLEN',
                'phone_1' => '4567890',
                'email' => 'john.allen@email.com',
                'address_1' => '25 MAIN STREET',
                'address_2' => 'GEORGETOWN',
                'place_of_employment' => 'ABC COMPANY',
            ],
            [
                'client_id' => 'RM59270',
                'title' => 'MS',
                'first_name' => 'KELLY',
                'last_name' => 'ALLEN',
                'phone_1' => '5678901',
                'phone_2' => '9876543',
                'email' => 'kelly.allen@email.com',
                'address_1' => '15 SUNSET BLVD',
                'address_2' => 'PARADISE',
                'place_of_employment' => 'DESIGN STUDIO',
                'work_telephone' => '2345678',
            ],
            [
                'client_id' => 'RM45159',
                'title' => 'MRS',
                'first_name' => 'MARIA',
                'last_name' => 'ALLEN',
                'phone_1' => '6789012',
                'email' => 'maria.allen@email.com',
                'address_1' => '88 OCEAN VIEW',
                'address_2' => 'WEST BAY',
                'place_of_employment' => 'BANK OF CAYMAN',
                'work_telephone' => '3456789',
                'guarantor_title' => 'MR',
                'guarantor_first_name' => 'ROBERT',
                'guarantor_last_name' => 'SMITH',
                'guarantor_phone' => '7890123',
                'guarantor_address_1' => '22 NORTH SOUND',
                'guarantor_place_of_employment' => 'GOVERNMENT',
            ],
            [
                'client_id' => 'RM2001',
                'title' => 'DR',
                'first_name' => 'SARAH',
                'last_name' => 'JOHNSON',
                'phone_1' => '7890123',
                'email' => 'dr.sarah@hospital.com',
                'address_1' => '12 MEDICAL CENTER',
                'address_2' => 'CAMANA BAY',
                'place_of_employment' => 'CAYMAN ISLANDS HOSPITAL',
                'work_telephone' => '9456789',
                'work_permit_na' => true,
            ],
            [
                'client_id' => 'RM3045',
                'title' => 'MR',
                'first_name' => 'MICHAEL',
                'last_name' => 'BROWN',
                'phone_1' => '8901234',
                'phone_2' => '5432109',
                'email' => 'michael.brown@finance.com',
                'address_1' => '67 FINANCIAL DISTRICT',
                'address_2' => 'GEORGE TOWN',
                'place_of_employment' => 'INVESTMENT FIRM',
                'work_telephone' => '4567890',
                'ref_title' => 'MS',
                'ref_first_name' => 'LINDA',
                'ref_last_name' => 'WHITE',
                'ref_phone' => '6789012',
            ],
            [
                'client_id' => 'RM4078',
                'title' => 'MISS',
                'first_name' => 'JENNIFER',
                'last_name' => 'DAVIS',
                'phone_1' => '9012345',
                'email' => 'jennifer.davis@school.edu',
                'address_1' => '33 EDUCATION LANE',
                'address_2' => 'BODDEN TOWN',
                'place_of_employment' => 'CAYMAN ACADEMY',
                'work_telephone' => '5678901',
                'middle_name' => 'MARIE',
            ],
            [
                'client_id' => 'RM5123',
                'title' => 'MR',
                'first_name' => 'DAVID',
                'last_name' => 'WILSON',
                'phone_1' => '0123456',
                'email' => 'david.wilson@construction.com',
                'address_1' => '99 INDUSTRIAL PARK',
                'address_2' => 'EAST END',
                'place_of_employment' => 'CONSTRUCTION LTD',
                'work_telephone' => '6789012',
                'guarantor_title' => 'MRS',
                'guarantor_first_name' => 'PATRICIA',
                'guarantor_last_name' => 'WILSON',
                'guarantor_phone' => '8901234',
                'guarantor_address_1' => '99 INDUSTRIAL PARK',
                'guarantor_address_2' => 'EAST END',
            ]
        ];

        foreach ($clients as $clientData) {
            Client::updateOrCreate(
                ['client_id' => $clientData['client_id']],
                $clientData
            );
        }
    }
}
