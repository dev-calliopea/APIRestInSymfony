import {Wish} from './WishInterface';

export interface WishlistInterface {
    id: number;
    name: string;
    status:string;
    wishes : Wish[];
}