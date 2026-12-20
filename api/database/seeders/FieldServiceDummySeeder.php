<?php

namespace Database\Seeders;

use Carbon\CarbonImmutable;
use Domain\Auth\Models\User;
use Domain\Employees\Models\Employee;
use Domain\FieldService\Enums\AssignmentRole;
use Domain\FieldService\Enums\ServiceRequestChannel;
use Domain\FieldService\Enums\ServiceRequestPreferredWindow;
use Domain\FieldService\Enums\ServiceRequestStatus;
use Domain\FieldService\Enums\ServiceRequestType;
use Domain\FieldService\Enums\TaskStatus;
use Domain\FieldService\Enums\VisitStatus;
use Domain\FieldService\Enums\WorkOrderPriority;
use Domain\FieldService\Enums\WorkOrderSource;
use Domain\FieldService\Enums\WorkOrderStatus;
use Domain\FieldService\Enums\WorkOrderType;
use Domain\FieldService\Models\Customer;
use Domain\FieldService\Models\PlannedMaintenance;
use Domain\FieldService\Models\ServiceRequest;
use Domain\FieldService\Models\ServiceSite;
use Domain\FieldService\Models\ServiceVisit;
use Domain\FieldService\Models\VisitAssignment;
use Domain\FieldService\Models\WorkOrder;
use Domain\FieldService\Support\ServiceRequestActivity;
use Domain\FieldService\Support\ServiceRequestNumber;
use Domain\FieldService\Support\WorkOrderActivity;
use Domain\FieldService\Support\WorkOrderNumber;
use Illuminate\Database\Seeder;

class FieldServiceDummySeeder extends Seeder
{
    private ?User $admin = null;

    /** @var array<string, Employee> */
    private array $employees = [];

    public function run(): void
    {
        if (app()->environment('production')) {
            return;
        }

        $this->admin = User::query()->where('email', 'admin@hanab.test')->first();
        $this->employees = Employee::query()
            ->whereIn('employee_number', [
                'ORG-1401',
                'ORG-1402',
                'ORG-1403',
                'ORG-1404',
                'ORG-1406',
                'ORG-1408',
                'ORG-1409',
                'ORG-1502',
            ])
            ->get()
            ->keyBy('employee_number')
            ->all();

        $sites = $this->seedCustomersAndSites();
        $this->seedServiceRequests($sites);
        $this->seedWorkOrders($sites);
        $this->seedPlannedMaintenances($sites);
        $this->seedPortalRequests();
    }

    /**
     * @return array<string, ServiceSite>
     */
    private function seedCustomersAndSites(): array
    {
        $havenstad = $this->customer('DUMMY-HAVEN', 'Havenstad Beheer B.V.', 'info@havenstad.example.test', '0105551101');
        $delta = $this->customer('DUMMY-DELTA', 'Delta Zorggroep', 'facilitair@deltazorg.example.test', '0305552202');
        $groenrijk = $this->customer('DUMMY-GROEN', 'Groenrijk Vastgoed', 'beheer@groenrijk.example.test', '0405553303');
        $lichtstad = $this->customer('DUMMY-LICHT', 'Lichtstad Kantoren B.V.', 'receptie@lichtstad.example.test', '0205554404');
        $inactive = $this->customer('DUMMY-OUD', 'Oude Klant B.V.', 'oud@example.test', '0105550000', false);

        return [
            'maasvlakte' => $this->site($havenstad, 'Magazijn Maasvlakte', 'Antarcticaweg 12', '3199KA', 'Rotterdam', 'Meld je bij de portier van het magazijn.'),
            'wilhelmina' => $this->site($havenstad, 'Kantoor Wilhelminakade', 'Wilhelminakade 101', '3072AP', 'Rotterdam', 'Receptie op de begane grond.'),
            'lunetten' => $this->site($delta, 'Verpleeghuis Lunetten', 'Hondsrug 180', '3524BZ', 'Utrecht', 'Meld je bij de technische dienst.'),
            'poli' => $this->site($delta, 'Polikliniek Centrum', 'Catharijnesingel 55', '3511GC', 'Utrecht', 'Gebruik de dienstingang aan de zijkant.'),
            'woensel' => $this->site($groenrijk, 'Winkelcentrum Woensel', 'Winston Churchilllaan 88', '5623KW', 'Eindhoven', 'Laden en lossen via de expeditiehof.'),
            'strijp' => $this->site($groenrijk, 'Parkeergarage Strijp', 'Torenallee 20', '5617BC', 'Eindhoven', 'Toegang via de beheerdersruimte.'),
            'zuidas' => $this->site($lichtstad, 'Kantoortoren Zuidas', 'Gustav Mahlerlaan 10', '1082PP', 'Amsterdam', 'Aanmelden bij de receptie, legitimatie verplicht.'),
            'sloten' => $this->site($lichtstad, 'Bedrijfsverzamelgebouw Sloten', 'Overschiestraat 61', '1062XD', 'Amsterdam', 'Sleutel ophalen bij de huismeester.'),
            'oud' => $this->site($inactive, 'Gesloten vestiging', 'Oude Dijk 1', '3062AB', 'Rotterdam', null, false),
        ];
    }

    /**
     * @param  array<string, ServiceSite>  $sites
     */
    private function seedServiceRequests(array $sites): void
    {
        $this->request($sites['maasvlakte'], 'DUMMY-SR-01', [
            'title' => 'Hefdeur magazijn sluit niet',
            'description' => 'De roldeur van dock 3 blijft halverwege hangen.',
            'reporter_name' => 'Peter de Graaf',
            'reporter_email' => 'p.degraaf@havenstad.example.test',
            'reporter_phone' => '0611111101',
            'channel' => ServiceRequestChannel::Phone,
            'request_type' => ServiceRequestType::Fault,
            'preferred_service_date' => '2026-12-21',
            'preferred_time_window' => ServiceRequestPreferredWindow::Morning,
            'received_at' => '2026-12-18 08:15:00',
            'status' => ServiceRequestStatus::New,
        ]);

        $this->request($sites['lunetten'], 'DUMMY-SR-02', [
            'title' => 'Storing warmtepomp Lunetten',
            'description' => 'De warmtepomp geeft een storing E14 en de afdeling is te koud.',
            'reporter_name' => 'Marieke Vos',
            'reporter_email' => 'm.vos@deltazorg.example.test',
            'channel' => ServiceRequestChannel::Email,
            'request_type' => ServiceRequestType::Fault,
            'preferred_service_date' => '2026-12-20',
            'preferred_time_window' => ServiceRequestPreferredWindow::Afternoon,
            'received_at' => '2026-12-18 14:40:00',
            'status' => ServiceRequestStatus::InReview,
            'internal_notes' => 'Eerst telefonisch navragen of de storing nog actief is.',
        ]);

        $handled = $this->request($sites['woensel'], 'DUMMY-SR-03', [
            'title' => 'Vraag over filtervervanging',
            'description' => 'Klant vraagt of de filters van de luchtbehandeling dit kwartaal al zijn vervangen.',
            'reporter_name' => 'Ahmed El Idrissi',
            'channel' => ServiceRequestChannel::Internal,
            'request_type' => ServiceRequestType::General,
            'received_at' => '2026-12-16 10:00:00',
            'status' => ServiceRequestStatus::Handled,
            'resolution' => 'Telefonisch toegelicht. Geen veldbezoek nodig.',
            'handled_at' => '2026-12-16 11:20:00',
        ]);
        if ($handled->wasRecentlyCreated) {
            ServiceRequestActivity::record($handled, 'handled', ['resolution' => $handled->resolution], $this->admin);
        }

        $this->request($sites['zuidas'], 'DUMMY-SR-04', [
            'title' => 'Onderhoudsverzoek klimaat Zuidas',
            'description' => 'Graag het jaarlijkse onderhoud van de klimaatinstallatie inplannen.',
            'reporter_name' => 'Sanne de Wit',
            'reporter_email' => 's.dewit@lichtstad.example.test',
            'channel' => ServiceRequestChannel::Email,
            'request_type' => ServiceRequestType::Maintenance,
            'preferred_service_date' => '2027-01-12',
            'preferred_time_window' => ServiceRequestPreferredWindow::Flexible,
            'received_at' => '2026-12-17 09:05:00',
            'status' => ServiceRequestStatus::New,
        ]);

        $noSiteCustomer = $sites['poli']->customer;
        $this->request(null, 'DUMMY-SR-05', [
            'customer_id' => $noSiteCustomer->id,
            'title' => 'Algemene vraag zonder locatie',
            'description' => 'Klant weet nog niet op welke locatie de storing zit.',
            'reporter_name' => 'Receptie Delta',
            'reporter_phone' => '0305552202',
            'channel' => ServiceRequestChannel::Phone,
            'request_type' => ServiceRequestType::General,
            'received_at' => '2026-12-19 07:50:00',
            'status' => ServiceRequestStatus::New,
        ]);

        $urgent = $this->request($sites['strijp'], 'DUMMY-SR-06', [
            'title' => 'Wateroverlast parkeergarage',
            'description' => 'Er staat water bij de verdeelinrichting van de parkeergarage.',
            'reporter_name' => 'Beheerder Strijp',
            'reporter_phone' => '0644444406',
            'channel' => ServiceRequestChannel::Phone,
            'request_type' => ServiceRequestType::Fault,
            'preferred_time_window' => ServiceRequestPreferredWindow::Evening,
            'received_at' => '2026-12-19 06:30:00',
            'status' => ServiceRequestStatus::InReview,
            'internal_notes' => 'Spoedintake. Werkopdracht nog te beoordelen.',
        ]);

        $linked = $this->request($sites['wilhelmina'], 'DUMMY-SR-07', [
            'title' => 'TL-verlichting kantoortuin knippert',
            'description' => 'Meerdere armaturen op de tweede verdieping knipperen.',
            'reporter_name' => 'Office manager Havenstad',
            'channel' => ServiceRequestChannel::Email,
            'request_type' => ServiceRequestType::Fault,
            'received_at' => '2026-12-15 13:10:00',
            'status' => ServiceRequestStatus::InReview,
        ]);

        $followUp = $this->request($sites['sloten'], 'DUMMY-SR-08', [
            'title' => 'CV-ketel valt steeds uit',
            'description' => 'De ketel slaat af na ongeveer twintig minuten.',
            'reporter_name' => 'Huismeester Sloten',
            'channel' => ServiceRequestChannel::Other,
            'request_type' => ServiceRequestType::Fault,
            'preferred_service_date' => '2026-12-22',
            'preferred_time_window' => ServiceRequestPreferredWindow::Morning,
            'received_at' => '2026-12-14 16:25:00',
            'status' => ServiceRequestStatus::InReview,
        ]);

        $this->rememberRequestLinks($urgent, $linked, $followUp);
    }

    /**
     * @param  array<string, ServiceSite>  $sites
     */
    private function seedWorkOrders(array $sites): void
    {
        $draft = $this->workOrder($sites['maasvlakte'], 'DUMMY-WO-01', [
            'title' => 'Inspectie noodverlichting magazijn',
            'description' => 'Jaarlijkse inspectie van de noodverlichting in het magazijn.',
            'type' => WorkOrderType::Inspection,
            'priority' => WorkOrderPriority::Low,
            'status' => WorkOrderStatus::Draft,
            'source' => WorkOrderSource::Internal,
            'requested_date' => '2026-12-19',
            'due_date' => '2027-01-16',
        ]);
        $this->task($draft, 'Loop alle noodarmaturen na', 1);
        $this->material($draft, 'LED-noodarmatuur', 'stuks', 4, 0, 'NV-LED-04');

        $planned = $this->workOrder($sites['wilhelmina'], 'DUMMY-WO-02', [
            'title' => 'TL-verlichting kantoortuin herstellen',
            'description' => 'Knipperende armaturen op de tweede verdieping vervangen.',
            'type' => WorkOrderType::Repair,
            'priority' => WorkOrderPriority::Normal,
            'status' => WorkOrderStatus::Planned,
            'source' => WorkOrderSource::Email,
            'contact_name' => 'Office manager Havenstad',
            'requested_date' => '2026-12-15',
            'due_date' => '2026-12-22',
        ]);
        $plannedVisit = $this->visit($planned, '2026-12-22', '09:00', '12:00', VisitStatus::Scheduled, 'Aanmelden bij receptie.');
        $this->assign($plannedVisit, 'ORG-1401', AssignmentRole::Lead);
        $this->assign($plannedVisit, 'ORG-1404', AssignmentRole::Assistant);
        $this->task($planned, 'Armaturen nalopen', 1, $plannedVisit);
        $this->material($planned, 'LED-buis 150cm', 'stuks', 8, 0, 'LED-150', $plannedVisit);
        $this->linkRequest('DUMMY-SR-07', $planned);

        $inProgress = $this->workOrder($sites['lunetten'], 'DUMMY-WO-03', [
            'title' => 'Warmtepomp Lunetten storingsdienst',
            'description' => 'Storing E14 onderzoeken en de afdeling weer op temperatuur brengen.',
            'type' => WorkOrderType::Repair,
            'priority' => WorkOrderPriority::High,
            'status' => WorkOrderStatus::InProgress,
            'source' => WorkOrderSource::Email,
            'requested_date' => '2026-12-18',
            'due_date' => '2026-12-19',
        ]);
        $activeVisit = $this->visit($inProgress, '2026-12-19', '08:30', '12:30', VisitStatus::InProgress, 'Technische dienst is aanwezig.', '2026-12-19 08:40');
        $this->assign($activeVisit, 'ORG-1402', AssignmentRole::Lead, true);
        $this->task($inProgress, 'Storingscode uitlezen', 1, $activeVisit, true);
        $this->task($inProgress, 'Warmtepomp opnieuw inregelen', 2, $activeVisit);
        $this->finding($inProgress, $activeVisit, 'Vervuilde verdamper', 'De verdamper is sterk vervuild en beperkt de capaciteit.');
        $this->linkRequest('DUMMY-SR-02', $inProgress);

        $onHold = $this->workOrder($sites['poli'], 'DUMMY-WO-04', [
            'title' => 'Luchtbehandeling polikliniek wacht op onderdeel',
            'description' => 'De frequentieregelaar is defect. Nieuw onderdeel is besteld.',
            'type' => WorkOrderType::Repair,
            'priority' => WorkOrderPriority::High,
            'status' => WorkOrderStatus::OnHold,
            'source' => WorkOrderSource::Phone,
            'requested_date' => '2026-12-12',
            'due_date' => '2026-12-23',
        ]);
        $holdVisit = $this->visit($onHold, '2026-12-16', '13:00', '16:00', VisitStatus::Completed, null, '2026-12-16 13:10', '2026-12-16 15:40', 'Regelaar defect, onderdeel besteld.');
        $this->assign($holdVisit, 'ORG-1406', AssignmentRole::Lead, true);
        $this->material($onHold, 'Frequentieregelaar 4kW', 'stuks', 1, 0, 'FR-4KW');
        $this->finding($onHold, $holdVisit, 'Frequentieregelaar defect', 'Vervanging nodig voordat de installatie weer in bedrijf kan.');

        $completed = $this->workOrder($sites['woensel'], 'DUMMY-WO-05', [
            'title' => 'Filterwissel luchtbehandeling Woensel',
            'description' => 'Periodieke filterwissel van de winkelcentruminstallatie.',
            'type' => WorkOrderType::Maintenance,
            'priority' => WorkOrderPriority::Normal,
            'status' => WorkOrderStatus::Completed,
            'source' => WorkOrderSource::Internal,
            'requested_date' => '2026-12-10',
            'due_date' => '2026-12-17',
            'completed_at' => '2026-12-17 15:10:00',
            'resolution' => 'Filters vervangen, installatie draait binnen specificatie.',
        ]);
        $doneVisit = $this->visit($completed, '2026-12-17', '09:00', '14:00', VisitStatus::Completed, null, '2026-12-17 09:05', '2026-12-17 13:50', 'Filters gewisseld en drukverschil gemeten.');
        $this->assign($doneVisit, 'ORG-1408', AssignmentRole::Lead, true);
        $this->assign($doneVisit, 'ORG-1409', AssignmentRole::Technician, true);
        $this->task($completed, 'Oude filters verwijderen', 1, $doneVisit, true);
        $this->task($completed, 'Nieuwe filters plaatsen', 2, $doneVisit, true);
        $this->material($completed, 'Cassettefilter F7', 'stuks', 12, 12, 'F7-CASS', $doneVisit);
        $this->material($completed, 'Voorfilter G4', 'stuks', 12, 12, 'G4-VOOR');

        $cancelled = $this->workOrder($sites['zuidas'], 'DUMMY-WO-06', [
            'title' => 'Geannuleerde inspectie Zuidas',
            'description' => 'Inspectie is geannuleerd omdat de klant de opdracht heeft ingetrokken.',
            'type' => WorkOrderType::Inspection,
            'priority' => WorkOrderPriority::Low,
            'status' => WorkOrderStatus::Cancelled,
            'source' => WorkOrderSource::Other,
            'requested_date' => '2026-12-11',
            'due_date' => '2026-12-18',
        ]);
        $cancelledVisit = $this->visit($cancelled, '2026-12-18', '10:00', '12:00', VisitStatus::Cancelled, 'Klant heeft afgezegd.');
        $this->assign($cancelledVisit, 'ORG-1502', AssignmentRole::Inspector);

        $urgent = $this->workOrder($sites['strijp'], 'DUMMY-WO-07', [
            'title' => 'Spoed: water bij verdeelinrichting Strijp',
            'description' => 'Wateroverlast bij de verdeelinrichting van de parkeergarage.',
            'type' => WorkOrderType::Repair,
            'priority' => WorkOrderPriority::Urgent,
            'status' => WorkOrderStatus::Planned,
            'source' => WorkOrderSource::Phone,
            'requested_date' => '2026-12-19',
            'due_date' => '2026-12-19',
        ]);
        $urgentVisit = $this->visit($urgent, '2026-12-19', '14:00', '17:00', VisitStatus::Scheduled, 'Spoedbezoek, eerst spanningsloos maken.');
        $this->assign($urgentVisit, 'ORG-1401', AssignmentRole::Lead);
        $this->assign($urgentVisit, 'ORG-1402', AssignmentRole::Technician);
        $this->linkRequest('DUMMY-SR-06', $urgent);

        $followUp = $this->workOrder($sites['sloten'], 'DUMMY-WO-08', [
            'title' => 'CV-ketel Sloten storing en vervolgbezoek',
            'description' => 'Eerste bezoek heeft de oorzaak gevonden. Vervolgbezoek voor vervanging van de ontsteking.',
            'type' => WorkOrderType::Repair,
            'priority' => WorkOrderPriority::High,
            'status' => WorkOrderStatus::InProgress,
            'source' => WorkOrderSource::Other,
            'requested_date' => '2026-12-14',
            'due_date' => '2026-12-23',
        ]);
        $firstVisit = $this->visit($followUp, '2026-12-15', '10:00', '12:00', VisitStatus::Completed, null, '2026-12-15 10:05', '2026-12-15 11:45', 'Ontstekingselektrode is versleten.');
        $this->assign($firstVisit, 'ORG-1404', AssignmentRole::Lead, true);
        $secondVisit = $this->visit($followUp, '2026-12-23', '09:00', '11:30', VisitStatus::Scheduled, 'Onderdeel is binnen, vervolgbezoek.');
        $this->assign($secondVisit, 'ORG-1404', AssignmentRole::Lead);
        $this->finding($followUp, $firstVisit, 'Ontstekingselektrode versleten', 'Vervanging nodig tijdens het vervolgbezoek.');
        $this->material($followUp, 'Ontstekingselektrode', 'stuks', 1, 0, 'ONT-22', $secondVisit);
        $this->linkRequest('DUMMY-SR-08', $followUp);

        $install = $this->workOrder($sites['zuidas'], 'DUMMY-WO-09', [
            'title' => 'Nieuwe laadpunten Zuidas',
            'description' => 'Twee laadpunten in de parkeergarage aansluiten.',
            'type' => WorkOrderType::Installation,
            'priority' => WorkOrderPriority::Normal,
            'status' => WorkOrderStatus::Planned,
            'source' => WorkOrderSource::Internal,
            'requested_date' => '2026-12-08',
            'due_date' => '2026-12-24',
        ]);
        $installVisit = $this->visit($install, '2026-12-24', '08:00', '16:00', VisitStatus::Scheduled);
        $this->assign($installVisit, 'ORG-1406', AssignmentRole::Lead);
        $this->assign($installVisit, 'ORG-1408', AssignmentRole::Technician);
        $this->task($install, 'Voeding controleren', 1, $installVisit);
        $this->material($install, 'Laadpunt 11kW', 'stuks', 2, 0, 'LP-11');

        $other = $this->workOrder($sites['wilhelmina'], 'DUMMY-WO-10', [
            'title' => 'Sleutelplan kantoor bijwerken',
            'description' => 'Overige werkzaamheden: sleutelplan en toegangslijst actualiseren.',
            'type' => WorkOrderType::Other,
            'priority' => WorkOrderPriority::Low,
            'status' => WorkOrderStatus::Draft,
            'source' => WorkOrderSource::Internal,
            'requested_date' => '2026-12-19',
        ]);
        $this->task($other, 'Sleutelplan nalopen met receptie', 1);

        $unassigned = $this->workOrder($sites['poli'], 'DUMMY-WO-11', [
            'title' => 'Noodstroomtest polikliniek',
            'description' => 'Maandelijkse test van de noodstroomvoorziening. Nog geen monteur toegewezen.',
            'type' => WorkOrderType::Inspection,
            'priority' => WorkOrderPriority::Normal,
            'status' => WorkOrderStatus::Planned,
            'source' => WorkOrderSource::Internal,
            'requested_date' => '2026-12-18',
            'due_date' => '2026-12-21',
        ]);
        $this->visit($unassigned, '2026-12-21', '07:30', '09:00', VisitStatus::Scheduled, 'Nog toe te wijzen.');
    }

    /**
     * @param  array<string, ServiceSite>  $sites
     */
    private function seedPlannedMaintenances(array $sites): void
    {
        $this->maintenance($sites['maasvlakte'], 'DUMMY-PM-01', [
            'title' => 'DUMMY periodiek onderhoud roldeuren',
            'description' => 'Halfjaarlijks onderhoud van de roldeuren in het magazijn.',
            'planned_date' => '2026-12-22',
            'notes' => 'Nog geen werkopdracht. Verschijnt bij Niet ingepland.',
        ]);

        $this->maintenance($sites['lunetten'], 'DUMMY-PM-02', [
            'title' => 'DUMMY ketelonderhoud Lunetten',
            'description' => 'Jaarlijks ketelonderhoud. Werkopdracht bestaat, nog geen bezoek.',
            'planned_date' => '2026-12-30',
        ]);
        $linkedOnly = $this->workOrder($sites['lunetten'], 'DUMMY-WO-12', [
            'title' => 'DUMMY ketelonderhoud Lunetten',
            'description' => 'Werkopdracht gekoppeld, nog geen servicebezoek.',
            'type' => WorkOrderType::Maintenance,
            'priority' => WorkOrderPriority::Normal,
            'status' => WorkOrderStatus::Draft,
            'source' => WorkOrderSource::Internal,
            'due_date' => '2026-12-30',
        ]);
        $this->linkMaintenance('DUMMY-PM-02', $linkedOnly);

        $weekVisit = $this->plannedVisit(
            $sites['wilhelmina'],
            'DUMMY-PM-03',
            'DUMMY-WO-13',
            'DUMMY onderhoud luchtbehandeling Wilhelminakade',
            '2026-12-15',
            '2026-12-15',
            '09:00',
            '13:00',
            VisitStatus::Completed,
            WorkOrderStatus::Completed,
            ['ORG-1401'],
            'Filters en riemen gecontroleerd.',
        );
        $weekVisit->workOrder->forceFill([
            'completed_at' => '2026-12-15 13:20:00',
            'resolution' => 'Onderhoud uitgevoerd, installatie vrijgegeven.',
        ])->save();

        $this->plannedVisit(
            $sites['woensel'],
            'DUMMY-PM-04',
            'DUMMY-WO-14',
            'DUMMY onderhoud klimaat Winkelcentrum Woensel',
            '2026-12-16',
            '2026-12-16',
            '08:00',
            '12:00',
            VisitStatus::Scheduled,
            WorkOrderStatus::Planned,
            ['ORG-1402', 'ORG-1404'],
        );

        $this->plannedVisit(
            $sites['strijp'],
            'DUMMY-PM-05',
            'DUMMY-WO-15',
            'DUMMY inspectie ventilatie parkeergarage',
            '2026-12-17',
            '2026-12-17',
            '13:00',
            '16:00',
            VisitStatus::Scheduled,
            WorkOrderStatus::Planned,
            [],
        );

        $this->plannedVisit(
            $sites['zuidas'],
            'DUMMY-PM-06',
            'DUMMY-WO-16',
            'DUMMY onderhoud koelmachine Zuidas',
            '2026-12-18',
            '2026-12-18',
            '10:00',
            '15:00',
            VisitStatus::InProgress,
            WorkOrderStatus::InProgress,
            ['ORG-1406'],
        );

        $this->plannedVisit(
            $sites['poli'],
            'DUMMY-PM-07',
            'DUMMY-WO-17',
            'DUMMY onderhoud warmtapwater polikliniek',
            '2026-12-19',
            '2026-12-19',
            '08:00',
            '11:00',
            VisitStatus::Scheduled,
            WorkOrderStatus::Planned,
            ['ORG-1408'],
        );

        $this->plannedVisit(
            $sites['sloten'],
            'DUMMY-PM-08',
            'DUMMY-WO-18',
            'DUMMY inspectie brandkleppen Sloten',
            '2026-12-22',
            '2026-12-22',
            '09:30',
            '12:30',
            VisitStatus::Scheduled,
            WorkOrderStatus::Planned,
            ['ORG-1409', 'ORG-1502'],
        );

        $this->plannedVisit(
            $sites['maasvlakte'],
            'DUMMY-PM-09',
            'DUMMY-WO-19',
            'DUMMY onderhoud heftrucks laadperron',
            '2026-12-23',
            '2026-12-23',
            '07:00',
            '10:00',
            VisitStatus::Scheduled,
            WorkOrderStatus::Planned,
            ['ORG-1402'],
        );

        $this->plannedVisit(
            $sites['lunetten'],
            'DUMMY-PM-10',
            'DUMMY-WO-20',
            'DUMMY onderhoud luchtbehandeling Lunetten',
            '2027-01-08',
            '2027-01-08',
            '09:00',
            '14:00',
            VisitStatus::Scheduled,
            WorkOrderStatus::Planned,
            ['ORG-1401', 'ORG-1408'],
        );

        $this->maintenance($sites['woensel'], 'DUMMY-PM-11', [
            'title' => 'DUMMY jaarlijkse keuring Woensel',
            'description' => 'Keuring staat gepland, nog geen werkopdracht.',
            'planned_date' => '2027-01-20',
        ]);

        $cancelledOnly = $this->maintenance($sites['poli'], 'DUMMY-PM-12', [
            'title' => 'DUMMY geannuleerd bezoek polikliniek',
            'description' => 'Het enige bezoek is geannuleerd, daarom blijft dit onderhoud ongepland.',
            'planned_date' => '2026-12-18',
        ]);
        $cancelledOrder = $this->workOrder($sites['poli'], 'DUMMY-WO-21', [
            'title' => 'DUMMY geannuleerd bezoek polikliniek',
            'type' => WorkOrderType::Maintenance,
            'priority' => WorkOrderPriority::Normal,
            'status' => WorkOrderStatus::Planned,
            'source' => WorkOrderSource::Internal,
            'due_date' => '2026-12-18',
        ]);
        $this->visit($cancelledOrder, '2026-12-18', '11:00', '13:00', VisitStatus::Cancelled, 'Locatie was niet bereikbaar.');
        $this->linkMaintenanceRecord($cancelledOnly, $cancelledOrder);
    }

    private function seedPortalRequests(): void
    {
        $customer = Customer::query()->where('reference', 'WF02-DEMO')->first();
        $westpoort = $customer?->serviceSites()->where('name', 'Kantoorgebouw Westpoort')->first();
        $rijnpark = $customer?->serviceSites()->where('name', 'Bedrijfsgebouw Rijnpark')->first();
        $manager = User::query()->where('email', 'klantbeheerder@rivierenstad.example.test')->first();
        $reporter = User::query()->where('email', 'melder.westpoort@rivierenstad.example.test')->first();

        if (! $customer instanceof Customer || ! $westpoort instanceof ServiceSite || ! $rijnpark instanceof ServiceSite) {
            return;
        }

        $managerRequest = $this->request($rijnpark, 'DUMMY-SR-PORTAL-01', [
            'title' => 'DUMMY storing luchtgordijn Rijnpark',
            'description' => 'Het luchtgordijn bij de hoofdingang blaast niet meer.',
            'reporter_name' => $manager?->name ?? 'Noor van Dijk',
            'reporter_email' => $manager?->email,
            'channel' => ServiceRequestChannel::Portal,
            'request_type' => ServiceRequestType::Fault,
            'preferred_service_date' => '2026-12-22',
            'preferred_time_window' => ServiceRequestPreferredWindow::Morning,
            'received_at' => '2026-12-19 09:10:00',
            'status' => ServiceRequestStatus::New,
            'created_by' => $manager?->id,
        ]);

        $reporterRequest = $this->request($westpoort, 'DUMMY-SR-PORTAL-02', [
            'title' => 'DUMMY onderhoud ventilatie Westpoort',
            'description' => 'Graag het periodieke onderhoud van de ventilatie inplannen.',
            'reporter_name' => $reporter?->name ?? 'Lars Bakker',
            'reporter_email' => $reporter?->email,
            'channel' => ServiceRequestChannel::Portal,
            'request_type' => ServiceRequestType::Maintenance,
            'preferred_service_date' => '2027-01-09',
            'preferred_time_window' => ServiceRequestPreferredWindow::Afternoon,
            'received_at' => '2026-12-18 15:45:00',
            'status' => ServiceRequestStatus::InReview,
            'created_by' => $reporter?->id,
        ]);

        if ($reporterRequest->customerUpdates()->doesntExist()) {
            $reporterRequest->customerUpdates()->create([
                'message' => 'Uw onderhoudsverzoek is in behandeling genomen. Hanab neemt contact op over de planning.',
                'created_by' => $this->admin?->id,
            ]);
        }

        if ($managerRequest->wasRecentlyCreated) {
            ServiceRequestActivity::record($managerRequest, 'created', [
                'reference' => $managerRequest->reference,
            ], $manager);
        }
    }

    private function customer(string $reference, string $name, string $email, string $phone, bool $active = true): Customer
    {
        return Customer::query()->firstOrCreate(
            ['reference' => $reference],
            [
                'name' => $name,
                'email' => $email,
                'phone' => $phone,
                'is_active' => $active,
            ],
        );
    }

    private function site(Customer $customer, string $name, string $street, string $postalCode, string $city, ?string $instructions, bool $active = true): ServiceSite
    {
        return ServiceSite::query()->firstOrCreate(
            [
                'customer_id' => $customer->id,
                'name' => $name,
            ],
            [
                'street' => $street,
                'postal_code' => $postalCode,
                'city' => $city,
                'country' => 'NL',
                'instructions' => $instructions,
                'is_active' => $active,
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function request(?ServiceSite $site, string $marker, array $attributes): ServiceRequest
    {
        $customerId = $attributes['customer_id'] ?? $site?->customer_id;
        $existing = ServiceRequest::query()
            ->where('customer_id', $customerId)
            ->where('title', $attributes['title'])
            ->first();

        if ($existing instanceof ServiceRequest) {
            return $existing;
        }

        $request = ServiceRequest::query()->create([
            'reference' => ServiceRequestNumber::next(),
            'title' => $attributes['title'],
            'description' => $attributes['description'],
            'customer_id' => $customerId,
            'service_site_id' => $site?->id,
            'reporter_name' => $attributes['reporter_name'],
            'reporter_email' => $attributes['reporter_email'] ?? null,
            'reporter_phone' => $attributes['reporter_phone'] ?? null,
            'channel' => $attributes['channel'],
            'request_type' => $attributes['request_type'] ?? null,
            'preferred_service_date' => $attributes['preferred_service_date'] ?? null,
            'preferred_time_window' => $attributes['preferred_time_window'] ?? null,
            'received_at' => $attributes['received_at'],
            'status' => $attributes['status'],
            'internal_notes' => trim(($attributes['internal_notes'] ?? '')."\n[".$marker.']'),
            'resolution' => $attributes['resolution'] ?? null,
            'handled_at' => $attributes['handled_at'] ?? null,
            'created_by' => $attributes['created_by'] ?? $this->admin?->id,
        ]);

        ServiceRequestActivity::record($request, 'created', [
            'reference' => $request->reference,
            'marker' => $marker,
        ], $this->admin);

        return $request;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function workOrder(ServiceSite $site, string $reference, array $attributes): WorkOrder
    {
        $existing = WorkOrder::query()->where('customer_reference', $reference)->first();
        if ($existing instanceof WorkOrder) {
            return $existing;
        }

        $workOrder = new WorkOrder;
        $workOrder->fill([
            'title' => $attributes['title'],
            'description' => $attributes['description'] ?? null,
            'customer_id' => $site->customer_id,
            'service_site_id' => $site->id,
            'contact_name' => $attributes['contact_name'] ?? null,
            'contact_email' => $attributes['contact_email'] ?? null,
            'contact_phone' => $attributes['contact_phone'] ?? null,
            'customer_reference' => $reference,
            'type' => $attributes['type'],
            'priority' => $attributes['priority'],
            'status' => $attributes['status'],
            'source' => $attributes['source'],
            'requested_date' => $attributes['requested_date'] ?? null,
            'due_date' => $attributes['due_date'] ?? null,
            'completed_at' => $attributes['completed_at'] ?? null,
            'resolution' => $attributes['resolution'] ?? null,
            'created_by' => $this->admin?->id,
        ]);
        $workOrder->number = WorkOrderNumber::next();
        $workOrder->save();
        $workOrder->rememberLocation();
        $workOrder->save();

        WorkOrderActivity::record($workOrder, 'created', [
            'number' => $workOrder->number,
            'title' => $workOrder->title,
            'customer_reference' => $reference,
        ], $this->admin);

        return $workOrder;
    }

    private function visit(
        WorkOrder $workOrder,
        string $date,
        string $start,
        string $end,
        VisitStatus $status,
        ?string $notes = null,
        ?string $actualStart = null,
        ?string $actualEnd = null,
        ?string $completionNotes = null,
    ): ServiceVisit {
        $plannedStart = $this->amsterdam($date, $start);
        $existing = $workOrder->visits()
            ->where('planned_start', $plannedStart)
            ->first();

        if ($existing instanceof ServiceVisit) {
            return $existing;
        }

        return $workOrder->visits()->create([
            'status' => $status,
            'planned_start' => $plannedStart,
            'planned_end' => $this->amsterdam($date, $end),
            'actual_start' => $actualStart ? $this->amsterdamDateTime($actualStart) : null,
            'actual_end' => $actualEnd ? $this->amsterdamDateTime($actualEnd) : null,
            'notes' => $notes,
            'completion_notes' => $completionNotes,
        ]);
    }

    private function assign(ServiceVisit $visit, string $employeeNumber, AssignmentRole $role, bool $accepted = false): void
    {
        $employee = $this->employees[$employeeNumber]
            ?? Employee::query()->where('employee_number', $employeeNumber)->first()
            ?? Employee::query()
                ->where('is_active', true)
                ->whereHas('employeeRole', fn ($query) => $query->where('name', 'Monteur'))
                ->orderBy('id')
                ->first();
        if (! $employee instanceof Employee) {
            return;
        }

        VisitAssignment::query()->firstOrCreate(
            [
                'service_visit_id' => $visit->id,
                'employee_id' => $employee->id,
            ],
            [
                'role' => $role,
                'assigned_at' => now(),
                'accepted_at' => $accepted ? now() : null,
            ],
        );
    }

    private function task(WorkOrder $workOrder, string $title, int $sort, ?ServiceVisit $visit = null, bool $completed = false): void
    {
        $workOrder->tasks()->firstOrCreate(
            ['title' => $title],
            [
                'service_visit_id' => $visit?->id,
                'status' => $completed ? TaskStatus::Completed : TaskStatus::Open,
                'sort_order' => $sort,
                'completed_by' => $completed ? ($this->employees['ORG-1401']->id ?? null) : null,
                'completed_at' => $completed ? now() : null,
            ],
        );
    }

    private function material(
        WorkOrder $workOrder,
        string $name,
        string $unit,
        float $planned,
        float $used,
        ?string $catalog = null,
        ?ServiceVisit $visit = null,
    ): void {
        $workOrder->materials()->firstOrCreate(
            ['name' => $name],
            [
                'service_visit_id' => $visit?->id,
                'unit' => $unit,
                'planned_quantity' => $planned,
                'used_quantity' => $used,
                'catalog_reference' => $catalog,
            ],
        );
    }

    private function finding(WorkOrder $workOrder, ?ServiceVisit $visit, string $title, string $description): void
    {
        $workOrder->findings()->firstOrCreate(
            ['title' => $title],
            [
                'service_visit_id' => $visit?->id,
                'description' => $description,
                'created_by' => $this->admin?->id,
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function maintenance(ServiceSite $site, string $marker, array $attributes): PlannedMaintenance
    {
        return PlannedMaintenance::query()->firstOrCreate(
            [
                'customer_id' => $site->customer_id,
                'title' => $attributes['title'],
            ],
            [
                'service_site_id' => $site->id,
                'description' => $attributes['description'] ?? null,
                'planned_date' => $attributes['planned_date'],
                'notes' => trim(($attributes['notes'] ?? '')."\n[".$marker.']'),
                'created_by' => $this->admin?->id,
            ],
        );
    }

    /**
     * @param  list<string>  $employeeNumbers
     */
    private function plannedVisit(
        ServiceSite $site,
        string $maintenanceMarker,
        string $workOrderReference,
        string $title,
        string $plannedDate,
        string $visitDate,
        string $start,
        string $end,
        VisitStatus $visitStatus,
        WorkOrderStatus $workOrderStatus,
        array $employeeNumbers,
        ?string $completionNotes = null,
    ): ServiceVisit {
        $maintenance = $this->maintenance($site, $maintenanceMarker, [
            'title' => $title,
            'description' => $title,
            'planned_date' => $plannedDate,
        ]);
        $workOrder = $this->workOrder($site, $workOrderReference, [
            'title' => $title,
            'description' => $title,
            'type' => WorkOrderType::Maintenance,
            'priority' => WorkOrderPriority::Normal,
            'status' => $workOrderStatus,
            'source' => WorkOrderSource::Internal,
            'due_date' => $plannedDate,
        ]);
        $this->linkMaintenanceRecord($maintenance, $workOrder);

        $actualStart = in_array($visitStatus, [VisitStatus::InProgress, VisitStatus::Completed], true) ? $visitDate.' '.$start : null;
        $actualEnd = $visitStatus === VisitStatus::Completed ? $visitDate.' '.$end : null;
        $visit = $this->visit($workOrder, $visitDate, $start, $end, $visitStatus, null, $actualStart, $actualEnd, $completionNotes);

        foreach ($employeeNumbers as $index => $employeeNumber) {
            $this->assign($visit, $employeeNumber, $index === 0 ? AssignmentRole::Lead : AssignmentRole::Technician, $visitStatus !== VisitStatus::Scheduled);
        }

        return $visit;
    }

    private function linkRequest(string $marker, WorkOrder $workOrder): void
    {
        $request = ServiceRequest::query()->where('internal_notes', 'like', '%'.$marker.'%')->first();
        if (! $request instanceof ServiceRequest) {
            return;
        }

        if (! $request->workOrders()->whereKey($workOrder->id)->exists()) {
            $request->workOrders()->attach($workOrder->id, ['linked_by' => $this->admin?->id]);
        }
    }

    private function linkMaintenance(string $marker, WorkOrder $workOrder): void
    {
        $maintenance = PlannedMaintenance::query()->where('notes', 'like', '%'.$marker.'%')->first();
        if ($maintenance instanceof PlannedMaintenance) {
            $this->linkMaintenanceRecord($maintenance, $workOrder);
        }
    }

    private function linkMaintenanceRecord(PlannedMaintenance $maintenance, WorkOrder $workOrder): void
    {
        if (! $maintenance->workOrders()->whereKey($workOrder->id)->exists()) {
            $maintenance->workOrders()->attach($workOrder->id, ['linked_by' => $this->admin?->id]);
        }
    }

    private function rememberRequestLinks(ServiceRequest ...$requests): void
    {
        foreach ($requests as $request) {
            if ($request->wasRecentlyCreated) {
                ServiceRequestActivity::record($request, 'reviewed', [], $this->admin);
            }
        }
    }

    private function amsterdam(string $date, string $time): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('Y-m-d H:i', $date.' '.$time, 'Europe/Amsterdam')->utc();
    }

    private function amsterdamDateTime(string $value): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('Y-m-d H:i', $value, 'Europe/Amsterdam')->utc();
    }
}
