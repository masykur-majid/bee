<?php

namespace App\Livewire;

use App\Events\JudgementSubmitted;
use App\Events\ParticipantsUpdate;
use App\Events\SpellingTimer;
use App\Models\BeeParticipant;
use App\Models\SpellingLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\WithoutUrlPagination;
use Livewire\WithPagination;
use Mary\Traits\Toast;

class BeeParticipantController extends Component
{
    use WithPagination;
    use WithoutUrlPagination;
    use Toast;

    public string $statusStage='', $wordStage='';
    
    public $colours = [
                        'bg-primary text-primary-content',
                        'bg-secondary text-secondary-content',
                        'bg-accent text-accent-content',
                        'bg-neutral text-neutral-content',
                        'bg-info text-info-content',
                        'bg-success text-success-content',
                        'bg-warning text-warning-content',
                        'bg-error text-error-content',
                      ];   
    
    
    public int $perPage = 20; 

    #[Validate('required|string|max:255')]
    public string $name = '';

    public string $searchByName = '';

    #[Validate('required|string|max:255')]
    public ?string $selectedLevel = 'ALL';

    #[Validate('required|string|max:255')]
    public ?string $selectedClass = null;

    public array $educationLevel = [
        ['id' => 'SMP', 'name' => 'SMP'],
        ['id' => 'SMK', 'name' => 'SMK']
    ];
    
    public string $orderColumn = 'is_active';
    public string $orderDirection = 'desc';
    
     

    /*  
    ------------------------------------------------------------------
    METHOD FOR FETCHING ALL PARTICIPANTS
    ------------------------------------------------------------------
    */
    #[Computed]
    public function participants()
    {
        $query = BeeParticipant::query();

        if ($this->selectedLevel != 'ALL') {
            $query->where('jenjang', '=', $this->selectedLevel);
                                
        }
        if(strlen($this->searchByName) > 1){
            $query->where('name', 'LIKE', '%'.$this->searchByName.'%');
        }
             
        return $query->orderBy($this->orderColumn, $this->orderDirection)
                     ->orderBy('is_active', 'asc')
                     ->orderBy('is_eliminated', 'asc')
                     ->paginate(50);
        
    }

    #[Computed()]
    public function activeParticipant(){
        $activeParticipant=BeeParticipant::where('is_active', '=', true)
                                ->where('is_eliminated', '=', false)
                                ->where('jenjang', '=', 'SMP')
                                ->first();
        $participantStageNumber = BeeParticipant::where('jenjang', '=', 'SMP')->orderBy('stage_number', 'asc')->first();
        if($activeParticipant === null && !is_null($participantStageNumber)){
            
            $this->switchActiveParticipant($participantStageNumber->id, true);
        }else{

            return $activeParticipant;
        }

    }

    
    #[Computed]
    public function availableClasses()
    {
        if($this->selectedLevel == 'SMK'){
            return [
                ['id' => 'RPL-2025', 'name' => 'RPL-2025' ],
                ['id' => 'MP-2025', 'name' => 'MP-2025' ],
                ['id' => 'RPL-2026', 'name' => 'RPL-2026' ],
                ['id' => 'MP-2026', 'name' => 'MP-2026' ],
            ];
        }

        if($this->selectedLevel == 'SMP'){
            return [
                ['id' => 'SMP-2024', 'name' => 'SMP-2024' ],
                ['id' => 'SMP-2025A', 'name' => 'SMP-2025A' ],
                ['id' => 'SMP-2025B', 'name' => 'SMP-2025B' ],
                ['id' => 'SMP-2026', 'name' => 'SMP-2026' ],
            ];
        }

        return [];
    }  

   

    /*  
    ------------------------------------------------------------------
    METHOD FOR ADDING NEW PARTICIPANTS
    ------------------------------------------------------------------
    */
    public function addParticipant()
    {
        $this->validate();
        try {
            BeeParticipant::create([
                'name' => $this->name,
                'jenjang' => $this->selectedLevel,
                'come_from' => $this->selectedClass,
                'is_active' => false,
            ]);
            
            broadcast(new ParticipantsUpdate());
            
            $this->toast(
                type: 'success',
                title: 'New Participant Added!',
                description: $this->name.' has been added as a participant',                  
                position: 'toast-top toast-end',    
                icon: 's-check-circle',             
                css: 'alert-success',    
                timeout: 3000,                      
                redirectTo: null
            );
            
            $this->reset(['name', 'selectedLevel', 'selectedClass']);
            

        } catch (\Throwable $th) {
            dd($th);
        }
        
    }


    /*  
    -----------------------------------------------------------------
    METHOD FOR REMOVING PARTICIPANT
    ------------------------------------------------------------------
    */
    public function removeParticipant($id)
    {
        try {
            $participant = BeeParticipant::findOrFail($id);
            $deletedName = $participant->name;
            $participant->delete();

            broadcast(new ParticipantsUpdate());
            $this->toast(
                    type: 'warning',
                    title: 'Participant Removed!',
                    description: $deletedName.' has been removed as a participant',                  
                    position: 'toast-top toast-end',    
                    icon: 'c-x-circle',             
                    css: 'alert-warning',    
                    timeout: 3000,                      
                    redirectTo: null
                );
        } catch (\Throwable $th) {
            $this->error('Something went wrong. Please try again.');
        }
        
    }

    /*  
    ------------------------------------------------------------------
        METHOD FOR SWITCHING ACTIVE PARTICIPANT
    ------------------------------------------------------------------
    */

    public function getDuration() {
        // Accesses the property from the child instance
        return $this->duration; 
    }

    public function switchActiveParticipant(int $id, bool $status)
    {
        $selectedParticipant = BeeParticipant::query()->select('id', 'jenjang', 'is_active')->where('id', '=', $id)->first();

        //if status become active, activate the id and deactive others
        if($status){
            $selectedParticipant->update(['is_active' => true]);
            $this->selectedLevel = $selectedParticipant->jenjang;
            $this->orderColumn = 'is_active';
            $this->orderDirection = 'desc';
            BeeParticipant::query()->where('id', '<>', $id)->update(['is_active' => false]);
            broadcast(new ParticipantsUpdate());
            
            
            
        }else{
            //if the toggle is become inactive, just deactiveate the id
            BeeParticipant::query()->where('id', '=', $id)->update(['is_active' => false]);
            broadcast(new ParticipantsUpdate());
            
        }

    }
    
     /*  
    -----------------------------------------------------------------
    METHOD FOR ELIMINATE PARTICIPANT
    ------------------------------------------------------------------
    */
    public function eliminateParticipant(int $id)
    {
        $selectedParticipant = BeeParticipant::query()->select('id', 'jenjang', 'is_eliminated')->where('id', '=', $id)->first();
        $selectedParticipant->update(['is_eliminated' => !$selectedParticipant->is_eliminated, 'is_active' => false]);
        broadcast(new ParticipantsUpdate());

    }

    public function sortByScore()
    {
        if($this->orderColumn === 'score')
        {
            $this->orderDirection = $this->orderDirection === 'asc' ? 'desc' : 'asc';
        }
        else{
            $this->orderColumn = 'score';
            $this->orderDirection = 'desc';
        }
    }

    

    public function sortByName()
    {
        if($this->orderColumn === 'name')
        {
            $this->orderDirection = $this->orderDirection === 'asc' ? 'desc' : 'asc';
        }
        else{
            $this->orderColumn = 'name';
            $this->orderDirection = 'asc';
        }
    }
    
    /*  
    -------------------------------------------
        METHOD FOR ADDING SCORE TO PRATICIPANT
    -------------------------------------------
    */

     public function addPoint(int $id)
    {
        $find = BeeParticipant::query()->where('id','=', $id)->increment('score');
    }
   

    /*  
    -------------------------------------------
        METHOD FOR RESETTING SCORE TO PRATICIPANT
    -------------------------------------------
    */
    public function resetScore(){
        BeeParticipant::query()->where('jenjang','=', 'SMK')->update(['score' => 0]);
    }

    /*  
    ------------------------------------------------------------------
        METHOD FOR GETTING INITIAL OF PARTICIPANTS NAME USED IN AVATAR
    ------------------------------------------------------------------
    */
    public function getInitials(string $name): string
    {
        // Extract individual words from the name
        $words = explode(' ', preg_replace('/\s+/', ' ', trim($name)));
        
        // Grab the first letter of the first and last word
        $firstInitials = isset($words[0]) ? mb_substr($words[0], 0, 1) : '';
        $lastInitials = isset($words[1]) ? mb_substr($words[count($words) - 1], 0, 1) : '';

        return strtoupper($firstInitials . $lastInitials);
    }
    
    
    /*  
    ------------------------------------------------------------------
        METHOD FOR SETTING COLOUR OF AVATAR PING ANIMATION
    ------------------------------------------------------------------
    */
    public function setColour()
    {
        $hue = rand(0, 360);
        return "background-color: hsl({$hue}, 75%, 45%) !important; color: #ffffff !important;";
    }

    #[Computed()]
    public function participantScore(){
        if($this->selectedLevel){
            return BeeParticipant::orderBy('score', 'desc')->where('jenjang', $this->selectedLevel)->get();
        }else{
            return [];
        }
        
    }
}
