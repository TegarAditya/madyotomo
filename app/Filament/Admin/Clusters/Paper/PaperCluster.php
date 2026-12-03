<?php

namespace App\Filament\Admin\Clusters\Paper;

use Filament\Clusters\Cluster;

class PaperCluster extends Cluster
{
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-squares-2x2';

    protected static string | \UnitEnum | null $navigationGroup = 'Master Produksi';
}
