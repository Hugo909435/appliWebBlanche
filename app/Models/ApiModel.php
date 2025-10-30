<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;

abstract class ApiModel extends Model
{
    public static function all($relations=[]): array
    {
        $class= get_called_class();

        $response =collect(self::getWithToken($class::getRoute(),['relations'=>json_encode($relations)]))
            ->map(function($item) use ($class){
                return $class::map($item);
            })->toArray();
//        dd($response);
        return $response;
    }

    public static function map($item)
    {
//        dd($item);
        try {
            $class = get_called_class();
            $object = new $class();
            foreach ($object->fillable as $key) {
                $object->$key = $item->$key;
            }
            // TODO Faire le try catch
            if (isset($object->casts)) {
                foreach ($object->casts as $key => $type) {
                    if (isset($item->$key)) {
                        $class = $object->casts[$key];
                        $object->$key = $class::map($item->$key);
                    }
                }
            }
        }catch(\Exception $e){
            dump($object);
            dump($item);
            throw $e;

        }
//        dd($object);
        return $object;
    }

    public static function find(int $id, $relations=[]): ?object
    {
        $class= get_called_class();
        $response = self::getWithToken($class::getRoute().'/'.$id,['relations'=>json_encode($relations)]);
//        dd($response);
        return $class::map($response);
    }

    public static function postLogin($route, $formParams)
    {
        $response = Http::post(config('api.url').'/'.$route,$formParams);
        return json_decode($response->body());
    }

    public static function postWithToken($route, array $formParams = null)
    {
        // Effectuer une requête POST avec le jeton d'authentification
        $response = Http::withToken(Session::get('api_token'))
            ->post(config('api.url') . '/' . $route, $formParams);

        // Retourner la réponse décodée
        return json_decode($response->body());
    }


    public static function getWithToken($route, $urlParams=null)
    {
//        dd(config('api.url').'/'.config('api.version').'/'.$route);
        $response = Http::withToken(Session::get('api_token'))->get(config('api.url').'/'.$route,$urlParams);
//        dd(json_decode($response->body()));
        return json_decode($response->body());
    }

    public static function putWithToken(string $route, array $formParams)
    {
        try {
            // Effectuer une requête PUT avec le jeton d'authentification
            $response = Http::withToken(Session::get('api_token'))
                ->put(config('api.url') . '/' . $route, $formParams);

            // Vérifiez si la requête a échoué
            if ($response->failed()) {
                throw new \Exception('Failed to update resource: ' . $response->body());
            }

            // Retourner la réponse décodée
            return json_decode($response->body());
        } catch (\Exception $e) {
            // Gérer les erreurs et les enregistrer pour le débogage
            \Log::error('Error in putWithToken:', [
                'route' => $route,
                'params' => $formParams,
                'message' => $e->getMessage(),
            ]);
            throw $e; // Relancer l'exception
        }
    }

    public static function deleteWithToken(string $route)
    {
        try {
            // Effectuer une requête PUT avec le jeton d'authentification
            $response = Http::withToken(Session::get('api_token'))
                ->delete(config('api.url') . '/' . $route);

            // Vérifiez si la requête a échoué
            if ($response->failed()) {
                throw new \Exception('Failed to update resource: ' . $response->body());
            }

            // Retourner la réponse décodée
            return json_decode($response->body());
        } catch (\Exception $e) {
            // Gérer les erreurs et les enregistrer pour le débogage
            \Log::error('Error in putWithToken:', [
                'route' => $route,
                'params' => $formParams,
                'message' => $e->getMessage(),
            ]);
            throw $e; // Relancer l'exception
        }
    }

}
