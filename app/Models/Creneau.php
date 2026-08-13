<?php

namespace App\Models;

use Carbon\Carbon;
use Database\Factories\CreneauFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['date', 'heure_debut', 'duree'])]
class Creneau extends Model
{
    /** @use HasFactory<CreneauFactory> */
    use HasFactory;

    protected $table = 'creneaux';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'heure_debut' => 'datetime:H:i:s',
            'duree' => 'integer',
        ];
    }

    public function rendezVous(): HasMany
    {
        return $this->hasMany(RendezVous::class);
    }

    public function rendezVousActif(): HasOne
    {
        return $this->hasOne(RendezVous::class)
            ->whereIn('statut', [RendezVous::STATUT_EN_ATTENTE, RendezVous::STATUT_CONFIRME]);
    }

    /**
     * Créneaux non passés (date/heure de début dans le futur).
     *
     * Un créneau est considéré passé lorsque son heure de début est antérieure
     * ou égale à l'instant courant. On conserve le créneau dont le début est
     * strictement dans le futur.
     */
    public function scopeDisponibles(Builder $query): Builder
    {
        $now = Carbon::now();

        return $query
            ->where(function (Builder $q) use ($now) {
                $q->whereDate('date', '>', $now->toDateString())
                    ->orWhere(function (Builder $q2) use ($now) {
                        $q2->whereDate('date', '=', $now->toDateString())
                            ->whereTime('heure_debut', '>', $now->format('H:i:s'));
                    });
            })
            ->whereDoesntHave('rendezVousActif');
    }

    /**
     * Créneaux déjà passés.
     */
    public function scopePasses(Builder $query): Builder
    {
        $now = Carbon::now();

        return $query
            ->where(function (Builder $q) use ($now) {
                $q->whereDate('date', '<', $now->toDateString())
                    ->orWhere(function (Builder $q2) use ($now) {
                        $q2->whereDate('date', '=', $now->toDateString())
                            ->whereTime('heure_debut', '<=', $now->format('H:i:s'));
                    });
            });
    }

    /**
     * Le créneau est-il passé ?
     *
     * Un créneau est passé si son instant de début est antérieur ou égal à
     * l'instant courant (règle choisie : à l'heure exacte, il n'est plus
     * réservable).
     */
    public function estPasse(): bool
    {
        return ! $this->debut()->isAfter(Carbon::now());
    }

    /**
     * Le créneau est-il réservé (rendez-vous actif) ?
     */
    public function estReserve(): bool
    {
        return $this->rendezVousActif()->exists();
    }

    /**
     * Le créneau est-il disponible à la réservation ?
     *
     * Il doit être dans le futur et ne pas posséder de rendez-vous actif.
     */
    public function estDisponible(): bool
    {
        return ! $this->estPasse() && ! $this->estReserve();
    }

    /**
     * Instants de début et de fin du créneau.
     */
    public function debut(): Carbon
    {
        return Carbon::parse($this->date->format('Y-m-d').' '.$this->heure_debut->format('H:i:s'));
    }

    public function fin(): Carbon
    {
        return $this->debut()->addMinutes($this->duree);
    }

    /**
     * Le créneau chevauche-t-il un autre créneau ?
     *
     * Règle de frontière : deux créneaux contigus (fin d'un = début de l'autre)
     * ne sont PAS considérés comme chevauchants.
     *
     * L'intervalle est [debut, fin[ : chevauchement si debut1 < fin2 ET debut2 < fin1.
     */
    public function chevauche(Creneau $other): bool
    {
        return self::intervallesChevauchent(
            $this->debut(),
            $this->fin(),
            $other->debut(),
            $other->fin(),
        );
    }

    /**
     * Détection générique de chevauchement entre deux intervalles [start1, end1[ et [start2, end2[.
     */
    public static function intervallesChevauchent(
        Carbon $start1,
        Carbon $end1,
        Carbon $start2,
        Carbon $end2,
    ): bool {
        return $start1->lt($end2) && $start2->lt($end1);
    }
}
