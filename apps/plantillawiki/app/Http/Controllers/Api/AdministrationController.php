<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\{User,Carrera};
use App\Support\EditorialBackup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Mail,Storage};
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\{Role,Permission};

class AdministrationController extends Controller
{
    const ABILITIES=['wiki_publish','project_review','academic_manage'];
    const ROLES=['admin','editor','reviewer','coordinador','teacher','student'];

    public function index()
    {
        $users=User::with('roles:id,name')->orderBy('name')->get(['id','name','email','role','last_login_at']);
        return response()->json(['users'=>$users,'invitations'=>DB::table('collaborator_invitations')->whereNull('accepted_at')->orderBy('name')->get(['id','name','email','role','expires_at']),
            'careers'=>Carrera::where('estado',true)->orderBy('name')->get(['id','name']),
            'settings'=>DB::table('fesol_settings')->first(),'backup'=>DB::table('editorial_backups')->latest('id')->first(['id','bytes','created_at']),
            'local_mail'=>config('mail.default')==='log']);
    }

    private function audit(Request $r,string $action): void
    {
        DB::table('administration_log')->insert(['actor'=>$r->user()?->name,'action'=>$action]);
    }

    public function settings(Request $r)
    {
        $data=$r->validate(['registration'=>'sometimes|boolean','review'=>'sometimes|boolean','attachments'=>'sometimes|boolean']);
        DB::transaction(function () use ($data,$r) {DB::table('fesol_settings')->where('id',1)->update($data);$this->audit($r,'Parámetros actualizados: '.implode(', ',array_keys($data)));});
        return response()->noContent();
    }

    public function role(Request $r,User $user)
    {
        $data=$r->validate(['role'=>['required',Rule::in(self::ROLES)]]);
        abort_if($user->id===$r->user()->id,422,'Tu propio rol debe cambiarlo otro administrador.');
        DB::transaction(function () use ($user,$r,$data) {
            $user=User::lockForUpdate()->findOrFail($user->id);
            $role=$data['role'];
            if ($role===$user->role) return;
            Role::findOrCreate($role,'api');
            $user->role=$role;$user->save();$user->syncRoles([$role]);
            foreach ($user->permissions()->whereIn('name', self::ABILITIES)->get() as $permission) {
                $user->revokePermissionTo($permission);
            }
            $this->grant($user,match($role){'editor'=>['wiki_publish'],'reviewer'=>['project_review'],default=>[]});
            $this->audit($r,'Rol de '.$user->email.' actualizado a '.$role);
        });
        return response()->noContent();
    }

    private function grant(User $u,array $abilities):void
    {
        foreach ($abilities as $name) $u->givePermissionTo(Permission::findOrCreate($name,'api'));
    }

    public function invite(Request $r)
    {
        $r->merge(['email'=>Str::lower(trim((string)$r->email))]);
        $data=$r->validate(['name'=>'required|string|max:150','email'=>'required|email|max:150|unique:users,email|unique:collaborator_invitations,email',
            'role'=>['required',Rule::in(['admin','editor','reviewer'])],'carrera_id'=>'nullable|integer|exists:carreras,id',
            'welcome'=>'nullable|string|max:2000','abilities'=>'present|array','abilities.*'=>[Rule::in(self::ABILITIES)],'copy_sender'=>'required|boolean']);
        $data['abilities']=json_encode(array_values(array_unique($data['abilities'])));
        $data['sender_id']=$r->user()->id;
        return $this->deliver($r,$data);
    }

    public function resend(Request $r,int $id)
    {
        return $this->deliver($r,[],$id);
    }

    private function deliver(Request $r,array $data,?int $id=null)
    {
        $local=config('mail.default')==='log';
        DB::transaction(function () use ($r,$data,$id,$local) {
            $token=Str::random(64);
            $fields=['token_hash'=>hash('sha256',$token),'expires_at'=>now()->addDays(7)];
            if ($id) {
                $invite=DB::table('collaborator_invitations')->where('id',$id)->whereNull('accepted_at')->lockForUpdate()->first();
                abort_unless($invite,404);
                DB::table('collaborator_invitations')->where('id',$id)->update($fields);
            } else {
                $id=DB::table('collaborator_invitations')->insertGetId(array_merge($data,$fields));
                $invite=DB::table('collaborator_invitations')->find($id);
            }
            $url=rtrim(config('app.frontend_url'),'/').'/invitacion#'.$token;
            $body="Hola, {$invite->name}.\n\nHas recibido una invitación a Wiki TDA.\n".($invite->welcome??'')."\n\nActiva tu cuenta en los próximos 7 días:\n".$url;
            Mail::raw($body,fn($m)=>$m->to($invite->email)->subject('Invitación a Wiki TDA'));
            if ($invite->copy_sender) Mail::raw('Invitación registrada para '.$invite->email.'.',fn($m)=>$m->to($r->user()->email)->subject('Confirmación de invitación'));
            $this->audit($r,($local?'Invitación registrada localmente para ':'Invitación enviada a ').$invite->email);
        });
        return response()->json(['local_mail'=>$local]);
    }

    public function accept(Request $r)
    {
        $data=$r->validate(['token'=>'required|string|size:64','password'=>'required|string|min:10|max:72|confirmed']);
        DB::transaction(function () use ($data) {
            $invite=DB::table('collaborator_invitations')->where('token_hash',hash('sha256',$data['token']))->whereNull('accepted_at')->where('expires_at','>',now())->lockForUpdate()->first();
            abort_unless($invite,422,'La invitación ha vencido o ya fue utilizada.');
            abort_if(User::where('email',$invite->email)->exists(),422,'El correo ya pertenece a una cuenta.');
            $u=User::create(['name'=>$invite->name,'email'=>$invite->email,'password'=>$data['password'],'role'=>$invite->role,'carrera_id'=>$invite->carrera_id,'email_verified_at'=>now()]);
            $u->syncRoles([Role::findOrCreate($invite->role,'api')]);$this->grant($u,json_decode($invite->abilities,true));
            DB::table('collaborator_invitations')->where('id',$invite->id)->update(['accepted_at'=>now()]);
            DB::table('administration_log')->insert(['actor'=>$u->name,'action'=>'Invitación aceptada']);
        });
        return response()->noContent();
    }

    public function backup(Request $r){return response()->json(['id'=>EditorialBackup::create($r->user()->name)],201);}
    public function download(int $id){$b=DB::table('editorial_backups')->find($id);abort_unless($b,404);return Storage::disk('local')->download($b->path,'FESOL-respaldo-'.$id.'.zip');}
    public function log(){return response()->json(DB::table('administration_log')->latest('id')->limit(100)->get());}
}
