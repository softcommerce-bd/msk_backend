<?php

namespace App\Http\Resources\V2;

use Illuminate\Http\Resources\Json\JsonResource;

class OnlyCategoryResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        // Decode banner image/link arrays
        // $image_ids = json_decode($this->header_banner_images, true) ?? [];
        // $link_values = json_decode($this->header_banner_links, true) ?? [];

        // // Map banner images to links
        // $header_banners = [];
        // foreach ($image_ids as $key => $media_id) {
        //     $header_banners[] = [
        //         'image' => $media_id ? uploaded_asset($media_id) : null,
        //         'link'  => $link_values[$key] ?? null,
        //     ];
        // }


        return [
            'id'              => $this->id,
            'category_name'   => $this->name,
            'category_slug'   => $this->slug,
            'short_description'   => $this->short_description ?? '',
            'order_level'   => $this->order_level ?? '',
            'banner'          => uploaded_asset($this->banner),
            'icon'            => uploaded_asset($this->icon),
            'cover_image'     => $this->cover_image ? uploaded_asset($this->cover_image) : null,
            // 'header_banners'  => $header_banners,
        ];
    }
}
