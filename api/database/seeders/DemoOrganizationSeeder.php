<?php

namespace Database\Seeders;

use Domain\Employees\Models\Certificate;
use Domain\Employees\Models\Employee;
use Domain\Employees\Models\EmployeeLocation;
use Domain\Employees\Models\EmployeeRole;
use Domain\Employees\Models\Skill;
use Domain\Messages\Actions\RecordMessageAction;
use Domain\Messages\Models\Message;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DemoOrganizationSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            return;
        }

        $created = [];
        foreach ($this->people() as $person) {
            $created[$person['number']] = $this->employee($person);
        }

        foreach ($this->people() as $person) {
            $employee = $created[$person['number']];
            $managerNumber = $person['manager'];
            if ($managerNumber === null || ! isset($created[$managerNumber])) {
                continue;
            }
            if ((int) $employee->manager_id !== (int) $created[$managerNumber]->id) {
                $employee->manager_id = $created[$managerNumber]->id;
                $employee->save();
            }
        }
    }

    /**
     * @param  array<string, mixed>  $person
     */
    private function employee(array $person): Employee
    {
        $role = EmployeeRole::query()->where('name', $person['role'])->first();
        $location = EmployeeLocation::query()->where('name', $person['location'])->first();

        $employee = Employee::query()->firstOrCreate(
            ['employee_number' => $person['number']],
            [
                'employee_role_id' => $role?->id,
                'employee_location_id' => $location?->id,
                'organization_level_id' => $role?->organization_level_id,
                'first_name' => $person['first_name'],
                'last_name' => $person['last_name'],
                'initials' => $person['initials'],
                'email' => $person['email'],
                'phone' => $person['phone'],
                'business_email' => $person['email'],
                'business_phone' => $person['phone'],
                'introduction' => $person['introduction'],
                'employment_type' => $person['employment_type'],
                'start_date' => $person['start_date'],
                'is_active' => $person['is_active'],
            ],
        );

        $this->attachSkills($employee, $person['skills']);
        $this->attachCertificates($employee, $person['certificates']);
        $this->publishIntroduction($employee);

        return $employee;
    }

    /**
     * @param  list<string>  $names
     */
    private function attachSkills(Employee $employee, array $names): void
    {
        foreach (Skill::query()->whereIn('name', $names)->pluck('id') as $id) {
            if ($employee->skills()->where('skills.id', $id)->exists()) {
                continue;
            }
            $employee->skills()->attach($id, [
                'level' => 3,
                'assessed_at' => now()->subMonths(2)->toDateString(),
            ]);
        }
    }

    /**
     * @param  list<string>  $names
     */
    private function attachCertificates(Employee $employee, array $names): void
    {
        foreach ($names as $name) {
            $certificate = Certificate::query()->where('name', $name)->first();
            if ($certificate === null || $employee->certificates()->where('certificates.id', $certificate->id)->exists()) {
                continue;
            }
            $employee->certificates()->attach($certificate->id, [
                'certificate_number' => $employee->employee_number.'-'.$certificate->code,
                'issued_at' => now()->subYear()->toDateString(),
                'expires_at' => now()->addYears(2)->toDateString(),
            ]);
        }
    }

    private function publishIntroduction(Employee $employee): void
    {
        if ($employee->introduction === null || $employee->introduction === '') {
            return;
        }

        RecordMessageAction::make()->execute([
            'type' => Message::TYPE_INTRODUCTION,
            'category' => Message::CATEGORY_PEOPLE,
            'status' => Message::STATUS_PUBLISHED,
            'title' => 'Introduction',
            'body' => $employee->introduction,
            'subject_name' => trim($employee->first_name.' '.$employee->last_name),
            'subject_employee_id' => $employee->id,
            'published_at' => Carbon::parse($employee->start_date)->max(now()->subMonths(2)),
            'dedupe_key' => 'introduction:'.$employee->id,
        ]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function people(): array
    {
        return [
            $this->person('ORG-1001', 'Sara', 'de Vries', 'S.V.', 'Directeur', 'Utrecht', 'internal', '2020-01-06', true, null, '+31610001001', 'Eindverantwoordelijk voor de organisatie.', ['Leidinggeven', 'Klantcontact'], ['VCA VOL']),
            $this->person('ORG-1101', 'Noah', 'Bakker', 'N.B.', 'Regiodirecteur', 'Groningen', 'internal', '2020-03-02', true, 'ORG-1001', '+31610001101', 'Verantwoordelijk voor de regio Noord.', ['Leidinggeven', 'Hoogspanning'], ['VCA VOL']),
            $this->person('ORG-1102', 'Emma', 'Visser', 'E.V.', 'Regiodirecteur', 'Utrecht', 'internal', '2020-03-02', true, 'ORG-1001', '+31610001102', 'Verantwoordelijk voor de regio Midden en West.', ['Leidinggeven', 'Laagspanning'], ['VCA VOL']),
            $this->person('ORG-1103', 'Lucas', 'Janssen', 'L.J.', 'Regiodirecteur', 'Eindhoven', 'internal', '2020-04-01', true, 'ORG-1001', '+31610001103', 'Verantwoordelijk voor de regio Zuid.', ['Leidinggeven', 'Warmtenetten'], ['VCA VOL']),
            $this->person('ORG-1201', 'Milan', 'de Boer', 'M.B.', 'Hoofd uitvoerder', 'Groningen', 'internal', '2021-01-11', true, 'ORG-1101', '+31610001201', 'Stuurt de uitvoering in Groningen aan.', ['Leidinggeven', 'Hoogspanning'], ['VCA VOL', 'BEI-LS']),
            $this->person('ORG-1202', 'Sophie', 'Meijer', 'S.M.', 'Hoofd uitvoerder', 'Utrecht', 'internal', '2021-02-01', true, 'ORG-1102', '+31610001202', 'Stuurt de uitvoering in Utrecht aan.', ['Leidinggeven', 'Laagspanning'], ['VCA VOL', 'NEN 3140']),
            $this->person('ORG-1203', 'Daan', 'Hendriks', 'D.H.', 'Hoofd uitvoerder', 'Den Haag', 'internal', '2021-02-15', true, 'ORG-1102', '+31610001203', 'Stuurt de uitvoering in Den Haag aan.', ['Leidinggeven', 'Laagspanning'], ['VCA VOL']),
            $this->person('ORG-1204', 'Lotte', 'van Dijk', 'L.D.', 'Hoofd uitvoerder', 'Eindhoven', 'internal', '2021-03-01', true, 'ORG-1103', '+31610001204', 'Stuurt de uitvoering in Eindhoven aan.', ['Leidinggeven', 'Warmtenetten'], ['VCA VOL']),
            $this->person('ORG-1301', 'Finn', 'Mulder', 'F.M.', 'Uitvoerder', 'Groningen', 'internal', '2022-01-10', true, 'ORG-1201', '+31610001301', 'Leidt het uitvoeringsteam in Groningen.', ['Hoogspanning', 'Samenwerken'], ['VCA VOL', 'BEI-LS']),
            $this->person('ORG-1302', 'Isa', 'de Groot', 'I.G.', 'Uitvoerder', 'Utrecht', 'internal', '2022-02-07', true, 'ORG-1202', '+31610001302', 'Leidt het uitvoeringsteam in Utrecht.', ['Laagspanning', 'Samenwerken'], ['VCA VOL', 'NEN 3140']),
            $this->person('ORG-1303', 'Sem', 'Bos', 'S.B.', 'Uitvoerder', 'Den Haag', 'internal', '2022-03-14', true, 'ORG-1203', '+31610001303', 'Leidt het uitvoeringsteam in Den Haag.', ['Laagspanning', 'Samenwerken'], ['VCA VOL']),
            $this->person('ORG-1304', 'Noor', 'Kuipers', 'N.K.', 'Uitvoerder', 'Eindhoven', 'internal', '2022-04-04', true, 'ORG-1204', '+31610001304', 'Leidt het uitvoeringsteam in Eindhoven.', ['Warmtenetten', 'Samenwerken'], ['VCA VOL']),
            $this->person('ORG-1401', 'Teun', 'Smit', 'T.S.', 'Monteur', 'Groningen', 'internal', '2023-01-09', true, 'ORG-1301', '+31610001401', 'Monteur hoogspanning in Groningen.', ['Hoogspanning', 'Samenwerken'], ['VCA Basis', 'BEI-LS']),
            $this->person('ORG-1402', 'Lisa', 'de Jong', 'L.J.', 'Monteur', 'Groningen', 'external', '2023-05-01', true, 'ORG-1301', '+31610001402', 'Monteur in Groningen.', ['Hoogspanning'], ['VCA Basis']),
            $this->person('ORG-1403', 'Bram', 'Vos', 'B.V.', 'Planner', 'Groningen', 'internal', '2023-02-13', true, 'ORG-1301', '+31610001403', 'Plant mensen en materiaal voor Groningen.', ['Werkvoorbereiding', 'Klantcontact'], ['VCA Basis']),
            $this->person('ORG-1404', 'Anna', 'Peters', 'A.P.', 'Monteur', 'Utrecht', 'internal', '2023-03-06', true, 'ORG-1302', '+31610001404', 'Monteur laagspanning in Utrecht.', ['Laagspanning', 'Samenwerken'], ['VCA Basis', 'NEN 3140']),
            $this->person('ORG-1405', 'Ruben', 'Dekker', 'R.D.', 'Calculator', 'Utrecht', 'internal', '2023-06-19', true, 'ORG-1302', '+31610001405', 'Stelt kostprijzen en offertes op.', ['Werkvoorbereiding'], ['VCA Basis']),
            $this->person('ORG-1406', 'Eva', 'Willems', 'E.W.', 'Monteur', 'Den Haag', 'internal', '2024-01-08', true, 'ORG-1303', '+31610001406', 'Monteur in Den Haag.', ['Laagspanning'], ['VCA Basis', 'NEN 3140']),
            $this->person('ORG-1407', 'Tim', 'Hoekstra', 'T.H.', 'Administrateur', 'Den Haag', 'internal', '2024-02-12', true, 'ORG-1303', '+31610001407', 'Ondersteunt de administratie in Den Haag.', ['Klantcontact'], ['VCA Basis']),
            $this->person('ORG-1408', 'Fleur', 'Brouwer', 'F.B.', 'Monteur', 'Eindhoven', 'internal', '2024-03-04', true, 'ORG-1304', '+31610001408', 'Monteur warmtenetten in Eindhoven.', ['Warmtenetten', 'Samenwerken'], ['VCA Basis']),
            $this->person('ORG-1409', 'Jesse', 'van Leeuwen', 'J.L.', 'Monteur', 'Eindhoven', 'external', '2024-04-15', true, 'ORG-1304', '+31610001409', 'Monteur in Eindhoven.', ['Warmtenetten'], ['VCA Basis']),
            $this->person('ORG-1410', 'Sanne', 'Prins', 'S.P.', 'Planner', 'Eindhoven', 'internal', '2024-05-06', true, 'ORG-1304', '+31610001410', 'Plant de werkzaamheden in Eindhoven.', ['Werkvoorbereiding'], ['VCA Basis']),
            $this->person('ORG-1501', 'Mark', 'de Wit', 'M.W.', 'Uitvoerder', 'Utrecht', 'internal', '2019-09-02', false, 'ORG-1001', '+31610001501', 'Voormalig uitvoerder in Utrecht.', ['Laagspanning'], ['VCA VOL']),
            $this->person('ORG-1502', 'Iris', 'Koning', 'I.K.', 'Monteur', 'Utrecht', 'internal', '2024-08-01', true, 'ORG-1302', '+31610001502', 'Monteur in Utrecht.', ['Laagspanning', 'Samenwerken'], ['VCA Basis']),
        ];
    }

    /**
     * @param  list<string>  $skills
     * @param  list<string>  $certificates
     * @return array<string, mixed>
     */
    private function person(
        string $number,
        string $firstName,
        string $lastName,
        string $initials,
        string $role,
        string $location,
        string $employmentType,
        string $startDate,
        bool $active,
        ?string $manager,
        string $phone,
        string $introduction,
        array $skills,
        array $certificates,
    ): array {
        $slug = strtolower(str_replace(' ', '.', $firstName.'.'.$lastName));

        return [
            'number' => $number,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'initials' => $initials,
            'role' => $role,
            'location' => $location,
            'employment_type' => $employmentType,
            'start_date' => $startDate,
            'is_active' => $active,
            'manager' => $manager,
            'email' => str_replace('..', '.', $slug).'@example.test',
            'phone' => $phone,
            'introduction' => $introduction,
            'skills' => $skills,
            'certificates' => $certificates,
        ];
    }
}
