<?php

namespace Asimnet\WbaFilament\Tests\Fixtures;

use Asimnet\WbaFilament\Filament\Actions\SendWbaMessageAction;
use Asimnet\WbaFilament\Filament\Actions\SendWbaMessageBulkAction;
use Closure;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * A throwaway Livewire table of TestRecipient records carrying the Send WhatsApp
 * row + bulk actions. Used to prove the actions attach to an arbitrary host
 * table. Resolver closures can be injected via the public static properties so a
 * test can exercise phoneResolver / parametersResolver.
 */
class TestRecipientsTable extends Component implements HasActions, HasForms, HasTable
{
    use InteractsWithActions;
    use InteractsWithForms;
    use InteractsWithTable;

    public static ?Closure $phoneResolver = null;

    public static ?Closure $parametersResolver = null;

    public static ?int $preselectedTemplateId = null;

    public function table(Table $table): Table
    {
        $bulk = SendWbaMessageBulkAction::make();
        $single = SendWbaMessageAction::make();

        if (static::$preselectedTemplateId !== null) {
            $bulk->template(static::$preselectedTemplateId);
            $single->template(static::$preselectedTemplateId);
        }

        if (static::$phoneResolver !== null) {
            $bulk->phoneResolver(static::$phoneResolver);
            $single->phoneResolver(static::$phoneResolver);
        }

        if (static::$parametersResolver !== null) {
            $bulk->parametersResolver(static::$parametersResolver);
            $single->parametersResolver(static::$parametersResolver);
        }

        return $table
            ->query(TestRecipient::query())
            ->columns([
                TextColumn::make('name'),
                TextColumn::make('phone'),
            ])
            ->recordActions([
                $single,
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    $bulk,
                ]),
            ]);
    }

    public function render(): View
    {
        return view('wba-filament-tests::test-recipients-table');
    }
}
