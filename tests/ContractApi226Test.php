<?php

declare(strict_types=1);

namespace TillioCrm\Api\Tests;

use PHPUnit\Framework\TestCase;
use TillioCrm\Api\Dto\Automation;
use TillioCrm\Api\Dto\AutomationAction;
use TillioCrm\Api\Dto\AutomationCondition;
use TillioCrm\Api\Dto\AutomationInput;
use TillioCrm\Api\Dto\Dashboard;
use TillioCrm\Api\Dto\DashboardInput;
use TillioCrm\Api\Dto\DashboardWidgetFilter;
use TillioCrm\Api\Dto\DashboardWidgetInput;
use TillioCrm\Api\Dto\DictionaryEntryInput;
use TillioCrm\Api\Dto\DocumentNumerationInput;
use TillioCrm\Api\Dto\Goal;
use TillioCrm\Api\Dto\GoalInput;
use TillioCrm\Api\Dto\GoalOwnerInput;
use TillioCrm\Api\Dto\GoalTargetInput;
use TillioCrm\Api\Dto\LeaderOf;
use TillioCrm\Api\Dto\LeadProcessInput;
use TillioCrm\Api\Dto\ProcessStage;
use TillioCrm\Api\Dto\ProcessStageInput;
use TillioCrm\Api\Dto\SystemUser;
use TillioCrm\Api\Dto\TaskInput;
use TillioCrm\Api\Dto\UserUpdateInput;
use TillioCrm\Api\Exception\TransportException;
use TillioCrm\Api\Tests\Support\FakeClock;
use TillioCrm\Api\Tests\Support\MockTransport;
use TillioCrm\Api\TillioClient;

/**
 * Kontrakt API 2.24.0 - 2.26.0: cele, pulpity, automatyzacje (odczyt, włączanie,
 * zapis), rodzaje wydarzeń kalendarza, zapis numeracji dokumentów, przełączanie
 * modułów oraz nowe pola istniejących encji (leaderOf, projectId zadania,
 * requiredFields etapu, templateStatuses procesu leadowego, icon słownika).
 */
final class ContractApi226Test extends TestCase
{
    private MockTransport $transport;

    protected function setUp(): void
    {
        $this->transport = new MockTransport();
    }

    private function client(): TillioClient
    {
        return new TillioClient([
            'apiKey' => 'Test:klucz',
            'tenantDomain' => 'firma.tillio.app',
            'tenantId' => 'firma-abc123',
            'rateLimits' => [],
            'transport' => $this->transport,
            'clock' => new FakeClock(),
        ]);
    }

    public function testGoalTemplatesListAndGet(): void
    {
        $goalJson = '{"id":514,"goalTemplateId":1,"name":"Q4","entity":"pipeline","measurementType":"sum","periodType":"month",'
            . '"startDate":"2026-10-01","endDate":"2026-12-31","ownerType":"user","isActive":true,"creatorUserId":1,'
            . '"createdAt":"2026-10-01T10:00:00+02:00","refreshedAt":null,"owners":[{"goalId":514,"userId":12,"departmentId":null,'
            . '"targets":[{"id":901,"startDate":"2026-10-01","endDate":"2026-10-31","value":"50000.00","currentValue":"12500.50"}]}]}';
        $this->transport
            ->queueJson(200, '{"data":[{"id":1,"name":"Wartość wygranych szans","entity":"pipeline","measurementType":"sum","valueField":"amount","dateField":"realCloseDate","isDefault":true,"creatorUserId":null,"goalsCount":3}]}')
            ->queueJson(200, '{"data":[' . $goalJson . '],"pagination":{"page":1,"limit":100,"total":1,"pages":1}}')
            ->queueJson(200, '{"data":' . $goalJson . '}');

        $template = $this->client()->goals()->templates()[0];
        self::assertSame('v2/goal/templates', $this->transport->lastRequest()->path);
        self::assertSame('sum', $template->measurementType);
        self::assertSame('amount', $template->valueField);
        self::assertTrue($template->isDefault);

        $page = $this->client()->goals()->list(['ownerUserId' => 12, 'isActive' => true]);
        self::assertSame('v2/goals', $this->transport->lastRequest()->path);
        self::assertSame(1, $page->total);

        $goal = $this->client()->goals()->get(514);
        self::assertSame('v2/goals/514', $this->transport->lastRequest()->path);
        self::assertSame('user', $goal->ownerType);
        self::assertSame(12, $goal->owners[0]->userId);
        self::assertSame(901, $goal->owners[0]->targets[0]->id);
        // Kwoty jako string - bez utraty precyzji.
        self::assertSame('12500.50', $goal->owners[0]->targets[0]->currentValue);
        self::assertNull($goal->refreshedAt);
    }

    public function testGoalCreateIsNotRetriedAndUpdateSendsOnlyGivenFields(): void
    {
        $input = new GoalInput(
            goalTemplateId: 1,
            name: 'Q4',
            periodType: 'month',
            startDate: '2026-10-01',
            endDate: '2026-12-31',
            owners: [new GoalOwnerInput(userId: 12, targets: [
                new GoalTargetInput(startDate: '2026-10-01', endDate: '2026-10-31', value: 50000),
            ])],
        );
        self::assertSame([
            'goalTemplateId' => 1,
            'name' => 'Q4',
            'periodType' => 'month',
            'startDate' => '2026-10-01',
            'endDate' => '2026-12-31',
            'owners' => [['userId' => 12, 'targets' => [['startDate' => '2026-10-01', 'endDate' => '2026-10-31', 'value' => 50000]]]],
        ], $input->toArray());

        // Timeout przy zakładaniu celu NIE jest ponawiany - drugi cel liczyłby się równolegle.
        $this->transport->queueThrowable(new TransportException('timeout'));
        try {
            $this->client()->goals()->create($input);
            self::fail('Oczekiwano TransportException');
        } catch (TransportException) {
        }
        self::assertCount(1, $this->transport->requests);

        $this->transport->queueJson(200, '{"data":{"id":514,"name":"Q4","isActive":false,"owners":[]}}');
        $result = $this->client()->goals()->update(514, new GoalInput(isActive: false, targets: [new GoalTargetInput(value: 60000, id: 901)]));
        self::assertSame('PUT', $this->transport->lastRequest()->method);
        self::assertSame('v2/goals/514', $this->transport->lastRequest()->path);
        self::assertSame(['isActive' => false, 'targets' => [['id' => 901, 'value' => 60000]]], $this->transport->lastRequest()->body);
        self::assertSame(514, $result->id);
        self::assertFalse(Goal::fromArray($result->data)->isActive);
    }

    public function testDashboardReadWithWidgetsAndFilters(): void
    {
        $this->transport->queueJson(200, '{"data":{"id":7,"name":"Sprzedaż","ownerUserId":12,"isPublic":false,"isArchived":false,'
            . '"createdAt":null,"defaultForUserIds":[12],"widgetsCount":1,"goalsCount":1,"goalIds":[514],'
            . '"widgets":[{"id":1534,"templateId":2,"module":"pipeline","name":"Wygrane","description":null,"chartType":"column",'
            . '"filters":[{"field":"pipelineStatusId","condition":"isIn","value":[3],"or":false,"locked":false},'
            . '{"field":"ownerUserId","condition":"isIn","value":["currentUser"],"or":false,"locked":true}],'
            . '"hiddenFiltersCount":1,"ownerUserId":12,"sharedWithDashboardIds":[]}]}}');

        $dashboard = $this->client()->dashboards()->get(7);
        self::assertSame('v2/dashboards/7', $this->transport->lastRequest()->path);
        self::assertSame([12], $dashboard->defaultForUserIds);
        self::assertSame([514], $dashboard->goalIds);
        $widget = $dashboard->widgets[0];
        self::assertSame('pipeline', $widget->module);
        self::assertSame([3], $widget->filters[0]->value);
        self::assertTrue($widget->filters[1]->locked);
        self::assertSame(1, $widget->hiddenFiltersCount);
        // Odesłany filtr zablokowany MUSI nieść `locked: true` - inaczej API dopisze go jako nowy.
        self::assertSame(['field' => 'ownerUserId', 'condition' => 'isIn', 'value' => ['currentUser'], 'or' => false, 'locked' => true], $widget->filters[1]->toArray());
        self::assertArrayNotHasKey('locked', $widget->filters[0]->toArray());
    }

    public function testDashboardWrites(): void
    {
        $dashboardJson = '{"data":{"id":7,"name":"Sprzedaż","widgets":[],"goalIds":[]},"info":{"warnings":{}}}';
        $this->transport
            ->queueJson(201, $dashboardJson)
            ->queueJson(200, $dashboardJson)
            ->queueJson(201, '{"data":{"id":8,"name":"Sprzedaż - Anna"}}')
            ->queueJson(200, $dashboardJson)
            ->queueJson(200, $dashboardJson)
            ->queueJson(200, '{"data":{"id":7,"name":"Sprzedaż"},"info":{"warnings":{"sharedWidget":{"code":"dashboard.sharedWidget"}}}}');
        $dashboards = $this->client()->dashboards();

        $created = $dashboards->create(new DashboardInput(name: 'Sprzedaż', ownerUserId: 12, defaultForUserIds: [12]));
        self::assertSame(['POST', 'v2/dashboards'], [$this->transport->lastRequest()->method, $this->transport->lastRequest()->path]);
        self::assertSame(['name' => 'Sprzedaż', 'ownerUserId' => 12, 'defaultForUserIds' => [12]], $this->transport->lastRequest()->body);
        self::assertSame(7, Dashboard::fromArray($created->data)->id);

        $dashboards->update(7, new DashboardInput(isArchived: true));
        self::assertSame(['PUT', 'v2/dashboards/7'], [$this->transport->lastRequest()->method, $this->transport->lastRequest()->path]);
        self::assertSame(['isArchived' => true], $this->transport->lastRequest()->body);

        $copy = $dashboards->duplicate(7, new DashboardInput(name: 'Sprzedaż - Anna', ownerUserId: 61207));
        self::assertSame('v2/dashboards/7/duplicate', $this->transport->lastRequest()->path);
        self::assertSame(8, $copy->id);

        $dashboards->addWidgets(7, templateIds: [1, 2]);
        self::assertSame(['POST', 'v2/dashboards/7/widgets'], [$this->transport->lastRequest()->method, $this->transport->lastRequest()->path]);
        // Pusta lista celów nie jest wysyłana.
        self::assertSame(['templateIds' => [1, 2]], $this->transport->lastRequest()->body);

        $dashboards->setWidgets(7, [1534], []);
        self::assertSame(['PUT', 'v2/dashboards/7/widgets'], [$this->transport->lastRequest()->method, $this->transport->lastRequest()->path]);
        // Tu `[]` ma znaczenie (odpina wszystkie cele) - musi dojechać.
        self::assertSame(['widgetIds' => [1534], 'goalIds' => []], $this->transport->lastRequest()->body);

        $result = $dashboards->updateWidget(7, 1534, new DashboardWidgetInput(name: 'Wygrane - kwartał', filters: [
            new DashboardWidgetFilter('realCloseDate', 'isEqual', 'thisQuarter'),
            new DashboardWidgetFilter('pipelineStatusId', 'isNull'),
        ]));
        self::assertSame('v2/dashboards/7/widgets/1534', $this->transport->lastRequest()->path);
        self::assertSame([
            'name' => 'Wygrane - kwartał',
            'filters' => [
                ['field' => 'realCloseDate', 'condition' => 'isEqual', 'value' => 'thisQuarter'],
                ['field' => 'pipelineStatusId', 'condition' => 'isNull'],
            ],
        ], $this->transport->lastRequest()->body);
        self::assertArrayHasKey('sharedWidget', $result->warnings);
    }

    public function testDashboardCatalogAndFields(): void
    {
        $this->transport
            ->queueJson(200, '{"data":[{"id":1,"module":"pipeline","name":"Wartość wygranych","description":null,"chartType":"column","isSystem":true,"ownerUserId":null,"filters":[],"hiddenFiltersCount":0}]}')
            ->queueJson(200, '{"data":[{"field":"amount","type":"decimal"},{"field":"contractor.contractorSourceId","type":"int"}]}');

        $templates = $this->client()->dashboards()->widgetTemplates('pipeline');
        self::assertSame('v2/dashboard/widget-templates', $this->transport->lastRequest()->path);
        self::assertSame(['module' => 'pipeline'], $this->transport->lastRequest()->query);
        self::assertTrue($templates[0]->isSystem);

        $fields = $this->client()->dashboards()->widgetFields('pipeline');
        self::assertSame(['module' => 'pipeline'], $this->transport->lastRequest()->query);
        self::assertSame('decimal', $fields[0]->type);
        self::assertSame('contractor.contractorSourceId', $fields[1]->field);
    }

    public function testAutomationListGetAndToggle(): void
    {
        $this->transport
            ->queueJson(200, '{"data":[{"id":512,"name":"Follow-up","entity":"pipeline","trigger":"update","isActive":true,"delayMinutes":0,"actions":[{"entity":"task","type":"create","delayMinutes":0}]}],"pagination":{"page":1,"limit":100,"total":1,"pages":1}}')
            ->queueJson(200, '{"data":{"id":512,"name":"Follow-up","entity":"pipeline","trigger":"update","isActive":true,"delayMinutes":0,'
                . '"conditions":[{"field":"pipelineStageId","condition":"isIn","value":[159],"or":false}],"hiddenConditionsCount":0,'
                . '"actions":[{"id":539,"entity":"task","type":"create","delayMinutes":0,"templateId":null,'
                . '"values":{"title":"Zapytać o ofertę","dueDate":{"in":2,"unit":"day"}},"hiddenValuesCount":1}]}}')
            ->queueJson(200, '{"data":{"id":512,"isActive":false,"actions":[]}}');

        $list = $this->client()->automations()->list(['entity' => 'contractor', 'isActive' => true]);
        self::assertSame('v2/automations', $this->transport->lastRequest()->path);
        self::assertSame([], $list->rows[0]->conditions);
        self::assertSame('task', $list->rows[0]->actions[0]->entity);

        $automation = $this->client()->automations()->get(512);
        self::assertSame('pipelineStageId', $automation->conditions[0]->field);
        self::assertSame(539, $automation->actions[0]->id);
        self::assertSame(['in' => 2, 'unit' => 'day'], $automation->actions[0]->values['dueDate']);
        // Odesłanie akcji z odczytu: bez hiddenValuesCount (tylko odczyt).
        self::assertSame(
            ['id' => 539, 'entity' => 'task', 'type' => 'create', 'delayMinutes' => 0, 'values' => ['title' => 'Zapytać o ofertę', 'dueDate' => ['in' => 2, 'unit' => 'day']]],
            $automation->actions[0]->toArray(),
        );

        $result = $this->client()->automations()->setActive(512, false);
        self::assertSame(['PUT', 'v2/automations/512'], [$this->transport->lastRequest()->method, $this->transport->lastRequest()->path]);
        self::assertSame(['isActive' => false], $this->transport->lastRequest()->body);
        self::assertFalse(Automation::fromArray($result->data)->isActive);
    }

    public function testAutomationCreateIsNotRetriedAndFieldsQuery(): void
    {
        $input = new AutomationInput(
            name: 'Follow-up',
            entity: 'pipeline',
            trigger: 'update',
            conditions: [new AutomationCondition('pipelineStageId', 'isIn', [159])],
            actions: [new AutomationAction(entity: 'task', type: 'create', values: ['ownerUserId' => ['fromTrigger' => 'ownerUserId']])],
        );
        self::assertSame([
            'name' => 'Follow-up',
            'entity' => 'pipeline',
            'trigger' => 'update',
            'conditions' => [['field' => 'pipelineStageId', 'condition' => 'isIn', 'value' => [159]]],
            'actions' => [['entity' => 'task', 'type' => 'create', 'values' => ['ownerUserId' => ['fromTrigger' => 'ownerUserId']]]],
        ], $input->toArray());

        $this->transport->queueJson(500, '{"_error":{"code":"server.error","message":"x"}}');
        try {
            $this->client()->automations()->create($input);
            self::fail('Oczekiwano wyjątku 500');
        } catch (\TillioCrm\Api\Exception\ServerException) {
        }
        self::assertCount(1, $this->transport->requests);

        $this->transport->queueJson(200, '{"data":{"entity":"pipeline","conditionFields":[{"field":"amount","type":"decimal","label":"Kwota"}],'
            . '"actions":[{"entity":"task","types":["create","createFromTemplate"]}],"actionFields":[{"field":"title","type":"string","label":"Tytuł","required":true,"acceptsCurrentUser":false}]}}');
        $fields = $this->client()->automations()->fields('pipeline', 'task');
        self::assertSame('v2/automation/fields', $this->transport->lastRequest()->path);
        self::assertSame(['entity' => 'pipeline', 'actionEntity' => 'task'], $this->transport->lastRequest()->query);
        self::assertSame('Kwota', $fields->conditionFields[0]->label);
        self::assertSame(['create', 'createFromTemplate'], $fields->actions[0]['types']);
        self::assertNotNull($fields->actionFields);
        self::assertTrue($fields->actionFields[0]->required);
    }

    public function testCalendarEventTypesNumerationsAndModules(): void
    {
        $this->transport
            ->queueJson(200, '{"data":[{"id":4,"name":"Pomiar","color":"#4b78c5","icon":"fal fa-ruler"}]}')
            ->queueJson(201, '{"data":{"id":5,"name":"Montaż","color":"#4b78c5","icon":"fal fa-calendar"}}')
            ->queueJson(201, '{"data":{"id":3,"schema":"OFR/[NR]/[YYYY]","startNumber":120,"resetPeriod":"year","active":true,"priority":0}}')
            ->queueJson(200, '{"data":{"id":"goals","name":"Cele","active":true,"accessUntil":null},"info":{"changed":true}}');

        $types = $this->client()->dictionaries()->calendarEventTypes();
        self::assertSame('v2/calendar/event-types', $this->transport->lastRequest()->path);
        self::assertSame('fal fa-ruler', $types[0]->icon);

        $created = $this->client()->dictionaries()->createCalendarEventType(new DictionaryEntryInput(name: 'Montaż'));
        self::assertSame(['POST', 'v2/calendar/event-types'], [$this->transport->lastRequest()->method, $this->transport->lastRequest()->path]);
        self::assertSame(5, $created->id);

        $numeration = $this->client()->generatedDocuments()->createNumeration(new DocumentNumerationInput(schema: 'OFR/[NR]/[YYYY]', startNumber: 120));
        self::assertSame(['POST', 'v2/document/numerations'], [$this->transport->lastRequest()->method, $this->transport->lastRequest()->path]);
        self::assertSame(['schema' => 'OFR/[NR]/[YYYY]', 'startNumber' => 120], $this->transport->lastRequest()->body);
        self::assertSame(120, $numeration->startNumber);

        $module = $this->client()->updateModule('goals', true);
        self::assertSame(['PUT', 'v2/modules/goals'], [$this->transport->lastRequest()->method, $this->transport->lastRequest()->path]);
        self::assertSame(['active' => true], $this->transport->lastRequest()->body);
        self::assertTrue($module->active);
    }

    public function testExistingEntityFieldsFrom224(): void
    {
        $user = SystemUser::fromArray(['id' => 7, 'leaderOf' => ['all' => false, 'userIds' => [12], 'departmentIds' => [3]]]);
        self::assertNotNull($user->leaderOf);
        self::assertSame([12], $user->leaderOf->userIds);
        self::assertTrue($user->leaderOf->isLeader());
        self::assertNull(SystemUser::fromArray(['id' => 7])->leaderOf, 'starsza instancja: brak pola = null');

        // leaderOf to kompletny zespół - zawsze trzy pola, także przy zdejmowaniu roli lidera.
        self::assertSame(
            ['leaderOf' => ['all' => false, 'userIds' => [], 'departmentIds' => []]],
            (new UserUpdateInput(leaderOf: new LeaderOf()))->toArray(),
        );

        self::assertSame(['title' => 'Montaż', 'projectId' => 27], (new TaskInput(title: 'Montaż', projectId: 27))->toArray());

        // [] zdejmuje wymagania etapu - musi dojechać, null = bez zmian.
        self::assertSame(['requiredFields' => []], (new ProcessStageInput(requiredFields: []))->toArray());
        self::assertSame(['amount'], ProcessStage::fromArray(['id' => 5, 'requiredFields' => ['amount']])->requiredFields);
        self::assertSame([], ProcessStage::fromArray(['id' => 5])->requiredFields);

        self::assertSame(
            ['name' => 'Leady B2B', 'stages' => [['name' => 'Nowy']], 'templateStatuses' => false],
            (new LeadProcessInput(name: 'Leady B2B', stages: [new ProcessStageInput(name: 'Nowy')], templateStatuses: false))->toArray(),
        );
    }
}
